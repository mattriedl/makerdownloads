#!/usr/bin/env python3
"""
make_thumbs.py - thumbnails and screenshots for every item in items_v2.csv (status "ready").

For each item (key = first 12 chars of sha1 of its library path):
  /srv/library/_thumbs/<key>/thumb.webp    600x600, the main card image
  /srv/library/_thumbs/<key>/shot1..4.webp up to 4 screenshots, 1200px wide max
Sources, in order: preview images already in the pack, PNG/JPG designs, SVG (rsvg-convert),
EPS/AI/PDF (Ghostscript), DXF (ezdxf), STL (rendered 3D view), and preview images pulled out of
.rar/.7z files without unpacking the rest. Design packs get a 3x3 contact sheet as the thumbnail.
Re-runnable: items that already have thumb.webp are skipped (--force to redo all, or
--redo-source="rendered 3D model" to redo only the ones made from that source).
Log: stdout. Result list: /srv/library/_scan/thumbs.csv
"""
import csv, hashlib, io, os, re, shutil, subprocess, sys, tempfile, time
from pathlib import Path
from PIL import Image, ImageOps

Image.MAX_IMAGE_PIXELS = 300_000_000
LIB = Path("/srv/library"); OUT = LIB / "_thumbs"
FORCE = "--force" in sys.argv
REDO = next((a.split("=", 1)[1] for a in sys.argv if a.startswith("--redo-source=")), None)
ONLY = next((a.split("=", 1)[1] for a in sys.argv if a.startswith("--limit=")), None)
RASTER = {"jpg", "jpeg", "png", "webp", "gif", "jfif"}
VECTOR_GS = {"eps", "ai", "pdf"}
BG = (255, 255, 255)


def ext(p):
    return p.name.lower().rsplit(".", 1)[-1] if "." in p.name else ""


def key_for(path):
    return hashlib.sha1(path.encode()).hexdigest()[:12]


def open_img(p):
    im = Image.open(p)
    im.load()
    if im.mode in ("RGBA", "LA", "P"):
        im = im.convert("RGBA")
        bg = Image.new("RGB", im.size, BG); bg.paste(im, mask=im.split()[-1]); return bg
    return im.convert("RGB")


def strengthen_line_art(im):
    """Cutting and craft files are often hairlines in pale colours (pink cut lines, light grey) that
    almost vanish in a small thumbnail. When an image is mostly white with thin marks, deepen the
    colours (hue kept) and, for very sparse drawings, thicken the lines a little."""
    import numpy as np
    from PIL import ImageFilter
    a = np.asarray(im.convert("RGB")).astype(np.float32)
    ink = 255 - a.min(axis=2)                       # 0 = white paper, 255 = black ink
    marks = ink > 12
    share = marks.mean()
    if share == 0 or share > 0.25:                  # blank, or a filled picture: leave it alone
        return im
    strong = float(np.percentile(ink[marks], 90))
    k = min(6.0, 230.0 / max(strong, 1.0))
    if k > 1.05:
        a = 255 - np.clip((255 - a) * k, 0, 255)
    out = Image.fromarray(a.astype(np.uint8))
    if share < 0.08:                                # hairlines: one pixel thicker
        out = out.filter(ImageFilter.MinFilter(3))
    return out


def render(p, tmp):
    """Return a PIL image for one file, or None (vector drawings get strengthen_line_art)."""
    e = ext(p)
    if e in RASTER:
        try:
            return open_img(p)
        except Exception as ex:
            print(f"    render failed {p.name}: {str(ex)[:120]}", flush=True)
            return None
    im = render_file(p, tmp, e)
    return strengthen_line_art(im) if im is not None and e != "stl" else im


def render_file(p, tmp, e):
    try:
        if e in RASTER:
            return open_img(p)
        if e in ("svg", "svgz"):
            out = tmp / "r.png"
            subprocess.run(["rsvg-convert", "-w", "800", "-a", "-b", "white", "-o", str(out), str(p)],
                           check=True, capture_output=True, timeout=60)
            return open_img(out)
        if e in VECTOR_GS:
            out = tmp / "r.png"
            subprocess.run(["gs", "-q", "-dSAFER", "-dBATCH", "-dNOPAUSE", "-dFirstPage=1", "-dLastPage=1",
                            "-dEPSCrop", "-sDEVICE=png16m", "-r100", f"-sOutputFile={out}", str(p)],
                           check=True, capture_output=True, timeout=90)
            return open_img(out)
        if e == "dxf":
            import ezdxf
            from ezdxf.addons.drawing import matplotlib as dm
            doc = ezdxf.readfile(str(p))
            out = tmp / "r.png"
            dm.qsave(doc.modelspace(), str(out), bg="#FFFFFF", dpi=100)
            return open_img(out)
        if e == "stl":
            return render_stl(p, tmp)
    except Exception as ex:
        print(f"    render failed {p.name}: {str(ex)[:120]}", flush=True)
    return None


def stand_upright(v):
    """Models are drawn Z-up, but some packs export Y-up (a figure then lies on its back). The side
    a model stands on carries a large flat face (a base, a floor): find the extreme side with the
    most outward-facing flat area and turn the model so that side is the bottom. Only clear cases
    move: the winning side needs 3x the flat area of the side opposite it and of the current bottom,
    so thin panels and tiles (flat on both faces) stay as they are."""
    import numpy as np
    n = np.cross(v[:, 1] - v[:, 0], v[:, 2] - v[:, 0])
    a = 0.5 * np.linalg.norm(n, axis=1)
    n = n / (2 * a[:, None] + 1e-12)
    c = v.mean(1)
    lo, hi = v.reshape(-1, 3).min(0), v.reshape(-1, 3).max(0)
    ext = np.maximum(hi - lo, 1e-9)
    flat = {}
    for ax in range(3):
        for sgn in (-1, 1):
            near = (c[:, ax] - lo[ax] < 0.03 * ext[ax]) if sgn < 0 else (hi[ax] - c[:, ax] < 0.03 * ext[ax])
            flat[(ax, sgn)] = float(a[near & (n[:, ax] * sgn > 0.95)].sum())
    bottom = max(flat, key=flat.get)
    if bottom == (2, -1) or flat[bottom] < 3 * max(flat[(bottom[0], -bottom[1])], flat[(2, -1)], 1e-9):
        return v
    ax, sgn = bottom
    if ax == 2:                                  # never flip over: a bench or table top looks like a base
        return v
    x, y, z = v[..., 0], v[..., 1], v[..., 2]
    if ax == 1:                                  # bottom at -Y: +Y becomes up (and the reverse)
        return np.stack([x, sgn * z, -sgn * y], -1)
    return np.stack([sgn * z, y, -sgn * x], -1)  # bottom on an X side


_FOLDER_TURNS = {}


def folder_turns(folder):
    """A pack exports all its models the same way, but one model alone can fool stand_upright()
    (a table top or wagon bed also looks like a base). So turn a folder's models only when at
    least two thirds of up to 6 of its STLs (smallest first, for speed) agree they need turning."""
    if folder not in _FOLDER_TURNS:
        import numpy as np
        from stl import mesh
        files = sorted((f for f in folder.iterdir() if f.suffix.lower() == ".stl" and f.stat().st_size < 120_000_000),
                       key=lambda f: f.stat().st_size)[:6]
        votes = 0
        for f in files:
            try:
                v = mesh.Mesh.from_file(str(f)).vectors.astype(np.float32)
                votes += stand_upright(v) is not v
            except Exception:
                pass
        _FOLDER_TURNS[folder] = bool(files) and votes * 3 >= len(files) * 2
    return _FOLDER_TURNS[folder]


def render_stl(p, tmp, res=1600):
    """Solid, shaded view of an STL: every triangle is sampled into a depth buffer (no triangles
    dropped, so no see-through holes), lit from the upper left, then downsampled for smooth edges."""
    import numpy as np
    from stl import mesh
    if p.stat().st_size > 400_000_000:
        return None
    v = mesh.Mesh.from_file(str(p)).vectors.astype(np.float32)          # (N, 3, 3)
    if len(v) == 0:
        return None
    if folder_turns(p.parent):
        v = stand_upright(v)
    az, el = np.radians(-50), np.radians(20)
    rz = np.array([[np.cos(az), -np.sin(az), 0], [np.sin(az), np.cos(az), 0], [0, 0, 1]], np.float32)
    v = v @ rz.T
    d = np.array([0, np.cos(el), -np.sin(el)], np.float32)                # view direction
    up = np.array([0, np.sin(el), np.cos(el)], np.float32)
    sx, sy, dz = v[..., 0], v @ up, v @ d                                 # screen x, screen y, depth
    mnx, mxx, mny, mxy = sx.min(), sx.max(), sy.min(), sy.max()
    scale = (res * 0.9) / max(mxx - mnx, mxy - mny, 1e-6)
    px = (sx - (mnx + mxx) / 2) * scale + res / 2
    py = res / 2 - (sy - (mny + mxy) / 2) * scale
    n = np.cross(v[:, 1] - v[:, 0], v[:, 2] - v[:, 0])
    n /= np.linalg.norm(n, axis=1, keepdims=True) + 1e-12
    light = -d * 0.75 + up * 0.55 + np.array([-0.35, 0, 0], np.float32)
    light /= np.linalg.norm(light)
    shade = 0.22 + 0.78 * np.abs(n @ light)                                # two-sided (open meshes)
    area = 0.5 * np.abs((px[:, 1] - px[:, 0]) * (py[:, 2] - py[:, 0]) - (px[:, 2] - px[:, 0]) * (py[:, 1] - py[:, 0]))
    # Big flat faces need many samples or the far side shows through as speckle; the overall
    # budget below still caps the total for very detailed models.
    k = np.clip(np.ceil(area * 2.5), 1, 2_000_000).astype(np.int64)
    budget = 18_000_000
    if k.sum() > budget:
        k = np.maximum(1, (k * budget // k.sum()))
    idx = np.repeat(np.arange(len(v)), k)
    rng = np.random.default_rng(0)
    a, b = rng.random(len(idx), np.float32), rng.random(len(idx), np.float32)
    flip = a + b > 1
    a[flip], b[flip] = 1 - a[flip], 1 - b[flip]
    first = np.concatenate(([0], np.cumsum(k)[:-1]))
    a[first], b[first] = 1 / 3, 1 / 3                                     # every triangle gets its centre
    def interp(q):
        return q[idx, 0] + a * (q[idx, 1] - q[idx, 0]) + b * (q[idx, 2] - q[idx, 0])
    X = np.clip(interp(px).astype(np.int64), 0, res - 1)
    Y = np.clip(interp(py).astype(np.int64), 0, res - 1)
    Z = interp(dz)
    order = np.argsort(-Z, kind="stable")                                # far first, near last wins
    pix = (Y * res + X)[order]
    flat = np.full(res * res, -1.0, np.float32)
    depth = np.full(res * res, np.inf, np.float32)
    flat[pix] = shade[idx][order]
    depth[pix] = Z[order]
    img, dep = flat.reshape(res, res), depth.reshape(res, res)
    # A pixel much farther than its nearest neighbour is the back surface showing through a gap
    # between samples: give it that neighbour's shade. Empty pixels next to the model are filled too.
    thresh = 0.012 * float(Z.max() - Z.min() or 1)
    shifts = [(dy, dx) for dy in (-1, 0, 1) for dx in (-1, 0, 1) if dy or dx]
    for _ in range(2):
        nd = np.stack([np.roll(dep, sh, (0, 1)) for sh in shifts])
        ni = np.stack([np.roll(img, sh, (0, 1)) for sh in shifts])
        best = nd.argmin(0)
        nmin = np.take_along_axis(nd, best[None], 0)[0]
        nimg = np.take_along_axis(ni, best[None], 0)[0]
        fix = np.isfinite(nmin) & ((dep > nmin + thresh) | (img < 0))
        img = np.where(fix, nimg, img)
        dep = np.where(fix, nmin, dep)
    base = np.array([0.66, 0.70, 0.78], np.float32)
    rgb = np.where(img[..., None] < 0, 1.0, img[..., None] * base)
    im = Image.fromarray((np.clip(rgb, 0, 1) * 255).astype(np.uint8))
    box = Image.fromarray(((img >= 0) * 255).astype(np.uint8)).getbbox()
    if box:
        im = im.crop(box)
    return fit(im, 800)


def from_archive(arch, tmp):
    """Pull up to 4 preview images out of a .rar/.7z without unpacking the rest."""
    d = tmp / "arch"; d.mkdir(exist_ok=True)
    subprocess.run(["7z", "e", "-y", "-p", f"-o{d}", str(arch), "-r", "*.jpg", "*.jpeg", "*.png", "*.webp", "*.jfif"],
                   capture_output=True, timeout=300)
    imgs = sorted((x for x in d.iterdir() if x.stat().st_size > 15_000), key=lambda x: -x.stat().st_size)
    return imgs[:4]


def fit(im, w, h=None):
    h = h or w
    return ImageOps.pad(im, (w, h), color=BG, method=Image.LANCZOS)


def contact_sheet(imgs, size=600, n=3):
    sheet = Image.new("RGB", (size, size), BG); cell = size // n
    for i, im in enumerate(imgs[: n * n]):
        sheet.paste(fit(im, cell - 6), ((i % n) * cell + 3, (i // n) * cell + 3))
    return sheet


def save(im, path, w):
    im = im.copy(); im.thumbnail((w, w), Image.LANCZOS)
    im.save(path, "WEBP", quality=82, method=5)


def pick_files(root):
    """Candidate files by priority: real previews, then designs, then models."""
    prev, designs, models, archives = [], [], [], []
    if root.is_file():
        return [], [], [], [root] if ext(root) in ("rar", "7z") else []
    for dp, dns, fns in os.walk(root):
        dns[:] = [x for x in dns if x != "__MACOSX"]
        for f in fns:
            p = Path(dp) / f
            if f.startswith("._"):
                continue
            e = ext(p)
            try:
                size = p.stat().st_size
            except OSError:
                continue
            if e in ("jpg", "jpeg", "webp", "jfif") and size > 15_000:
                prev.append(p)
            elif e == "png" and size > 15_000:
                (prev if re.search(r"preview|mock|cover|thumb|render|promo", f, re.I) else designs).append(p)
            elif e in ("svg", "svgz", "eps", "ai", "pdf", "dxf"):
                designs.append(p)
            elif e == "stl":
                models.append(p)
            elif e in ("rar", "7z"):
                archives.append(p)
    prev.sort(key=lambda p: -p.stat().st_size)
    # Supported versions show a forest of supports: render clean (unsupported) files first.
    supported = lambda p: bool(re.search(r"(?<!un)(?<!un_)(?<!un-)support", str(p), re.I))
    models.sort(key=lambda p: (supported(p), -p.stat().st_size))
    return prev, designs, models, archives


def main():
    OUT.mkdir(exist_ok=True)
    rows = [r for r in csv.DictReader(open(LIB / "_scan/items_v2.csv", encoding="utf-8-sig")) if r["status"] == "ready"]
    if ONLY:
        rows = rows[: int(ONLY)]
    old = {}
    if (LIB / "_scan/thumbs.csv").exists():
        old = {r["path"]: r for r in csv.DictReader(open(LIB / "_scan/thumbs.csv"))}
    results, t0 = [], time.time()
    for n, r in enumerate(rows, 1):
        k = key_for(r["path"]); d = OUT / k; d.mkdir(exist_ok=True)
        prev_src = old.get(r["path"], {}).get("source", "exists")
        redo = FORCE or (REDO and prev_src == REDO)
        if (d / "thumb.webp").exists() and not redo:
            results.append((r["id"], r["path"], k, prev_src, len(list(d.glob("shot*.webp"))))); continue
        for f in d.glob("*.webp"):
            f.unlink()
        root = LIB / r["path"]
        tmp = Path(tempfile.mkdtemp(prefix="thumb-"))
        try:
            prev, designs, models, archives = pick_files(root)
            shots, source = [], ""
            for p in prev[:4]:
                im = render(p, tmp)
                if im: shots.append(im)
            if shots: source = "preview images"
            if not shots and archives:
                for p in from_archive(archives[0], tmp):
                    im = render(p, tmp)
                    if im: shots.append(im)
                if shots: source = "images inside archive"
            design_imgs = []
            if designs:
                step = max(1, len(designs) // 9)
                for p in designs[::step][:9]:
                    im = render(p, tmp)
                    if im: design_imgs.append(im)
            if not shots and models:
                for p in models[:3]:
                    im = render(p, tmp)
                    if im: shots.append(im)
                if shots: source = "rendered 3D model"
            if design_imgs and r["category"] == "T-Shirt Designs":
                thumb = contact_sheet(design_imgs) if len(design_imgs) >= 4 else fit(design_imgs[0], 600)
                shots = shots[:2] + design_imgs[:4 - min(2, len(shots))]
                source = source or "rendered designs"
            elif shots:
                thumb = fit(shots[0], 600)
            elif design_imgs:
                thumb = fit(design_imgs[0], 600); shots = design_imgs[:4]; source = "rendered designs"
            else:
                results.append((r["id"], r["path"], k, "NO IMAGE", 0)); continue
            save(thumb, d / "thumb.webp", 600)
            for i, s in enumerate(shots[:4], 1):
                save(s, d / f"shot{i}.webp", 1200)
            results.append((r["id"], r["path"], k, source, min(4, len(shots))))
        except Exception as ex:
            results.append((r["id"], r["path"], k, f"ERROR {str(ex)[:80]}", 0))
        finally:
            shutil.rmtree(tmp, ignore_errors=True)
        if n % 25 == 0:
            print(f"{n}/{len(rows)} items, {time.time() - t0:.0f}s", flush=True)
    with open(LIB / "_scan/thumbs.csv", "w", newline="") as f:
        w = csv.writer(f); w.writerow(["id", "path", "key", "source", "screenshots"]); w.writerows(results)
    from collections import Counter
    print("Done", len(results), dict(Counter(x[3].split(" ")[0] if x[3].startswith(("ERROR", "NO")) else x[3] for x in results)))


if __name__ == "__main__":
    main()
