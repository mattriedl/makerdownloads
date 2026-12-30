"""Build a t-shirt pack for `php artisan tshirts:import-pack`.

    python3 tools/tshirts/build_pack.py content/tshirts/pack-1.json SRC OUT

SRC holds the unzipped print pack (png_12x16in_300dpi/, svg_vector/) and mockups/.
OUT gets designs/<slug>.zip (PNG, SVG, README.txt) and images/<slug>/thumb.webp, shot1.webp
(the mockup) and shot2.webp (the artwork on the mockup's shirt color). Needs Pillow.
"""
import json, sys, zipfile
from pathlib import Path
from PIL import Image

SHIRT_BG = {'black': (29, 29, 31), 'white': (245, 245, 245), 'heather gray': (201, 201, 201)}

manifest, src, out = Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3])
items = json.loads(manifest.read_text())['items']
(out / 'designs').mkdir(parents=True, exist_ok=True)
for d in items:
    slug = d['slug']
    png = src / 'png_12x16in_300dpi' / d['png']
    svg = src / 'svg_vector' / d['svg'] if d['svg'] else None
    mock = src / 'mockups' / d['mockup']
    readme = [d['title'], 'Downloaded from MakerDownloads.com', '', 'Files',
              f'- {slug}.png: 3600 x 4800 px with a transparent background. Prints at 12 x 16 inches at 300 dpi.'
              ' The artwork is centred and starts at the top edge.']
    if svg:
        readme.append(f'- {slug}.svg: vector file that scales to any size (not cropped to the 12 x 16 page).')
    readme += ['', f"Printed size of the artwork: about {d['width_in']} x {d['height_in']} inches."]
    if d['scan_dpi']:
        readme.append(f"Scanned from the original artwork: about {d['scan_dpi']} dpi at that size, so print it a little smaller for the sharpest result.")
    readme += [f"Best on: {d['best_on']}.", '', 'Licence',
               f"Artwork: \"{d['source_title']}\" by {d['artist']}, from {d['source_site']}:", d['source_url'],
               'Released under CC0 1.0 (public domain): free to use, change and sell, for personal and commercial',
               'work, with no credit required. https://creativecommons.org/publicdomain/zero/1.0/',
               'CC0 does not cover trademarks or the likeness of real people.', '']
    with zipfile.ZipFile(out / 'designs' / f'{slug}.zip', 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(png, f'{slug}.png', compress_type=zipfile.ZIP_STORED)
        if svg:
            z.write(svg, f'{slug}.svg')
        z.writestr('README.txt', '\r\n'.join(readme))

    img = out / 'images' / slug
    img.mkdir(parents=True, exist_ok=True)
    mk = Image.open(mock).convert('RGB')
    mk.resize((600, 600), Image.LANCZOS).save(img / 'thumb.webp', quality=82)
    mk.resize((1200, 1200), Image.LANCZOS).save(img / 'shot1.webp', quality=82)
    art = Image.open(png).convert('RGBA')
    art = art.crop(art.getchannel('A').point(lambda a: 255 if a > 8 else 0).getbbox() or (0, 0, *art.size))
    art.thumbnail((1040, 1040), Image.LANCZOS)
    bg = Image.new('RGBA', (1200, 1200), SHIRT_BG[d['shirt']] + (255,))
    bg.alpha_composite(art, ((1200 - art.width) // 2, (1200 - art.height) // 2))
    bg.convert('RGB').save(img / 'shot2.webp', quality=85)
    print('built', slug, flush=True)
print('BUILD DONE', len(items))
