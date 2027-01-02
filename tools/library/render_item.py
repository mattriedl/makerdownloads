#!/usr/bin/env python3
"""
render_item.py FOLDER OUTDIR - pictures for one pack from its own 3D models, ignoring any photos in
the folder (for packs whose only photo belongs to another pack).

Renders up to 4 STL files (clean before supported, largest first) with make_thumbs.render_stl and
writes OUTDIR/thumb.webp (600x600) and OUTDIR/shot1..4.webp (1200 px). Prints one line per picture;
exits 1 when no model could be rendered.
"""
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import make_thumbs as mt  # noqa: E402


def main():
    if len(sys.argv) != 3:
        print("usage: render_item.py FOLDER OUTDIR")
        return 2
    folder, out = Path(sys.argv[1]), Path(sys.argv[2])
    out.mkdir(parents=True, exist_ok=True)
    _, _, models, _ = mt.pick_files(folder)
    tmp = Path(tempfile.mkdtemp(prefix="render-item-"))
    shots = []
    for p in models:
        if len(shots) == 4:
            break
        im = mt.render_stl(p, tmp)
        if im is not None:
            shots.append(im)
            print(f"rendered {p.relative_to(folder)}", flush=True)
    if not shots:
        print("no model rendered")
        return 1
    mt.save(mt.fit(shots[0], 600), out / "thumb.webp", 600)
    for i, im in enumerate(shots, 1):
        mt.save(im, out / f"shot{i}.webp", 1200)
    return 0


if __name__ == "__main__":
    sys.exit(main())
