#!/usr/bin/env python3
"""
make_gallery.py - a fuller image gallery for each published item, so visitors can browse what
is inside a pack instead of seeing one to four images.

Input:  /tmp/gallery-items.json (exported by `php artisan library:gallery --export`)
Output: /srv/library/__gallery/<slug>/NN.webp (1200px max) and manifest.json [{file, caption}]

Per item, in order:
  1. the pack's own preview pictures (up to 12, or up to MAX when the pack has nothing else to show);
  2. one image per design (one format per design name: PNG/JPG, else SVG, else EPS/AI/PDF, else DXF);
  3. one rendered view per 3D model (clean, unsupported versions; one per model name).
At most MAX images. A pack with more designs/models than fit gets an even sample across the
whole pack plus, first, an overview sheet of up to 36 of them.
Re-runnable: items whose manifest exists are skipped unless --force or --slug=a,b.
"""
import json, os, re, shutil, sys, tempfile, time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import make_thumbs as mt  # noqa: E402  (render(), fit(), save(), contact_sheet())

from PIL import Image  # noqa: E402

LIB = Path("/srv/library")
OUT = LIB / "__gallery"  # "__" folders are skipped by the library scanner
MAX = 24
MAX_PREVIEWS = 12
SHEET = 36
FORCE = "--force" in sys.argv
ONLY = next((a.split("=", 1)[1].split(",") for a in sys.argv if a.startswith("--slug=")), None)

DESIGN_PREF = {"png": 0, "jpg": 0, "jpeg": 0, "svg": 1, "svgz": 1, "eps": 2, "ai": 2, "pdf": 2, "dxf": 3}
supported = lambda p: bool(re.search(r"(?<!un)(?<!un_)(?<!un-)support", str(p), re.I))


def caption_for(p: Path) -> str:
    """'Alien-Wing-A-v1.0.stl' -> 'Alien Wing A'."""
    name = re.sub(r"[_\-]+", " ", p.stem)
    name = re.sub(r"\s*\bv?\d+(\.\d+)+\s*$", "", name, flags=re.I)   # trailing version numbers
    return re.sub(r"\s+", " ", name).strip()[:80] or p.stem[:80]


def collect(item):
    """Preview pictures, designs (one file per name) and models (one per name) in the item's folders."""
    previews, designs, models = [], {}, {}
    excl = {os.path.normpath(e.strip()) for e in (item.get("exclude") or "").splitlines() if e.strip()}
    for path in item["paths"]:
        root = LIB / path
        if root.is_file():
            continue
        for dp, dns, fns in os.walk(root):
            rel = os.path.relpath(dp, root)
            dns[:] = sorted(d for d in dns if d != "__MACOSX" and os.path.normpath(os.path.join(rel, d)) not in excl)
            for f in sorted(fns):
                if f.startswith("._"):
                    continue
                p = Path(dp) / f
                e = mt.ext(p)
                try:
                    size = p.stat().st_size
                except OSError:
                    continue
                is_preview_png = e == "png" and re.search(r"preview|mock|cover|thumb|render|promo", f, re.I)
                if (e in ("jpg", "jpeg", "webp", "jfif") or is_preview_png) and size > 15_000:
                    previews.append(p)
                elif e in DESIGN_PREF and size > 2_000:
                    key = p.stem.lower()
                    if key not in designs or DESIGN_PREF[e] < DESIGN_PREF[mt.ext(designs[key])]:
                        designs[key] = p
                elif e == "stl" and not supported(p):
                    key = re.sub(r"[_\- ]*(v\d+(\.\d+)*)?$", "", p.stem.lower())
                    models.setdefault(key, p)
    previews.sort(key=lambda p: -p.stat().st_size)
    pieces = list(designs.values()) + list(models.values())
    # Picture-only packs (no designs or models to show) may fill the whole gallery with their previews.
    return previews[: MAX_PREVIEWS if pieces else MAX], list(designs.values()), list(models.values())


def spread(items, n):
    """n items spread evenly across the list (all of them if it is short enough)."""
    if len(items) <= n:
        return items
    step = len(items) / n
    return [items[int(i * step)] for i in range(n)]


def build(item):
    previews, designs, models = collect(item)
    pieces = designs + models
    d = OUT / item["slug"]
    if d.exists():
        shutil.rmtree(d)
    d.mkdir(parents=True)
    tmp = Path(tempfile.mkdtemp(prefix="gallery-"))
    shots = []  # (image, caption)
    cache = {}

    def draw(p):  # each file is rendered once, even when it is on the overview sheet too
        if p not in cache:
            cache[p] = mt.render(p, tmp)
        return cache[p]

    try:
        seen = []  # small greyscale fingerprints: a pack often holds the same picture at two sizes
        for p in previews:
            im = mt.render(p, tmp)
            if im:
                fp = list(im.convert("L").resize((16, 16)).getdata())
                if any(sum(abs(a - b) for a, b in zip(fp, s)) < 6 * 256 for s in seen):
                    continue
                seen.append(fp)
                shots.append((im, ""))
        room = MAX - len(shots)
        sample = spread(pieces, room)
        if len(pieces) > room and room > 1:
            # Overview sheet first, then one fewer individual image.
            sheet_imgs = [im for im in (draw(p) for p in spread(pieces, SHEET)) if im]
            if len(sheet_imgs) >= 4:
                cols = 6 if len(sheet_imgs) > 25 else 5 if len(sheet_imgs) > 16 else 4
                shots.append((mt.contact_sheet(sheet_imgs, size=1200, n=cols), f"Overview: {len(sheet_imgs)} of the {len(pieces)} pieces in this pack"))
                sample = spread(pieces, room - 1)
        for p in sample:
            im = draw(p)
            if im:
                shots.append((im, caption_for(p)))
        manifest = []
        for i, (im, cap) in enumerate(shots[:MAX], 1):
            name = f"{i:02d}.webp"
            mt.save(im, d / name, 1200)
            manifest.append({"file": name, "caption": cap})
        (d / "manifest.json").write_text(json.dumps(manifest, indent=1))
        return len(manifest), len(previews), len(pieces)
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def main():
    items = json.load(open("/tmp/gallery-items.json"))
    if ONLY:
        items = [i for i in items if i["slug"] in ONLY]
    t0 = time.time()
    for n, it in enumerate(items, 1):
        if not FORCE and not ONLY and (OUT / it["slug"] / "manifest.json").exists():
            continue
        try:
            made, prev, pieces = build(it)
            print(f"[{n}/{len(items)}] {it['slug']}: {made} images ({prev} previews, {pieces} designs/models) {time.time() - t0:.0f}s", flush=True)
        except Exception as ex:  # one bad pack must not stop the rest
            print(f"[{n}/{len(items)}] {it['slug']}: ERROR {str(ex)[:150]}", flush=True)
    print("DONE", flush=True)


if __name__ == "__main__":
    main()
