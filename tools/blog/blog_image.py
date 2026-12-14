#!/usr/bin/env python3
"""Add a photo for a blog article: downloads it, resizes it and records its credit.

  python3 tools/blog/blog_image.py search "resin 3d printer"            # list Commons photos with licenses
  python3 tools/blog/blog_image.py commons "File:Some photo.jpg" <name>  # add a Commons photo
  python3 tools/blog/blog_image.py item <item-slug> <name>               # add a library item's thumbnail

Saves public/images/blog/<name>.jpg (max 1600 px wide, under 400 KB) and writes its credit to
content/blog/images.json: source (page URL), author, license, license_url, credit (ready-made
caption text). Prints the credit line to paste into the <figcaption> / hero.credit.

Wikimedia rate-limits busy IPs (HTTP 429): the script waits and retries with backoff.
Only freely licensed files are accepted (CC0, public domain, CC BY, CC BY-SA); never NC or ND.
"""
import io
import json
import re
import sys
import time
import urllib.parse
import urllib.request
from html import unescape
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "public" / "images" / "blog"
CREDITS = ROOT / "content" / "blog" / "images.json"
SITE = "https://makerdownloads.com"
UA = "MakerDownloadsBlogBot/1.0 (https://makerdownloads.com/contact; blog photo credits)"
API = "https://commons.wikimedia.org/w/api.php"
OK_LICENSE = re.compile(r"^(cc0|public domain|pd|cc by(-sa)? \d(\.\d)?|cc by(-sa)?)", re.I)


def fetch(url, tries=6):
    delay = 5
    for attempt in range(tries):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": UA})
            with urllib.request.urlopen(req, timeout=60) as r:
                return r.read()
        except urllib.error.HTTPError as e:
            if e.code in (429, 503) and attempt < tries - 1:
                wait = min(int(e.headers.get("Retry-After") or delay), 180)
                print(f"  HTTP {e.code}, waiting {wait}s...", file=sys.stderr)
                time.sleep(wait)
                delay = min(delay * 2, 120)
                continue
            raise


def api(**params):
    params.update(format="json", formatversion="2")
    return json.loads(fetch(API + "?" + urllib.parse.urlencode(params)))


def strip(html):
    return re.sub(r"\s+", " ", unescape(re.sub(r"<[^>]+>", "", html or ""))).strip()


def file_info(title):
    data = api(action="query", prop="imageinfo", titles=title, iiprop="url|extmetadata|size|mime", iiurlwidth="1600")
    page = data["query"]["pages"][0]
    if "imageinfo" not in page:
        sys.exit(f"Not found on Commons: {title}")
    ii = page["imageinfo"][0]
    meta = ii.get("extmetadata", {})
    lic = strip(meta.get("LicenseShortName", {}).get("value"))
    return {
        "title": page["title"],
        "thumb": ii.get("thumburl") or ii["url"],
        "page": ii["descriptionurl"],
        "author": strip(meta.get("Artist", {}).get("value")) or "Unknown author",
        "license": lic,
        "license_url": meta.get("LicenseUrl", {}).get("value", ""),
        "mime": ii.get("mime", ""),
        "size": f'{ii.get("width")}x{ii.get("height")}',
    }


def save_jpeg(raw, name):
    from PIL import Image

    img = Image.open(io.BytesIO(raw))
    img = img.convert("RGB")
    if img.width > 1600:
        img = img.resize((1600, round(img.height * 1600 / img.width)), Image.LANCZOS)
    OUT.mkdir(parents=True, exist_ok=True)
    path = OUT / f"{name}.jpg"
    for q in (82, 75, 68, 60):
        buf = io.BytesIO()
        img.save(buf, "JPEG", quality=q, optimize=True, progressive=True)
        if buf.tell() <= 400 * 1024:
            break
    path.write_bytes(buf.getvalue())
    return path, img.width, img.height


def record(file, entry):
    data = json.loads(CREDITS.read_text()) if CREDITS.exists() else {}
    data[file] = entry
    CREDITS.write_text(json.dumps(dict(sorted(data.items())), indent=2, ensure_ascii=False) + "\n")


def cmd_search(query):
    data = api(action="query", generator="search", gsrsearch=f"filetype:bitmap {query}", gsrnamespace="6",
               gsrlimit="15", prop="imageinfo", iiprop="extmetadata|size")
    for p in data.get("query", {}).get("pages", []):
        meta = p["imageinfo"][0].get("extmetadata", {})
        lic = strip(meta.get("LicenseShortName", {}).get("value"))
        ok = "OK " if OK_LICENSE.match(lic) and not re.search(r"\b(nc|nd)\b", lic, re.I) else "-- "
        w, h = p["imageinfo"][0].get("width"), p["imageinfo"][0].get("height")
        desc = strip(meta.get("ImageDescription", {}).get("value"))[:90]
        print(f"{ok}{p['title']}  [{lic}, {w}x{h}]  {desc}")
    print("\nOnly use rows marked OK; open the file page to confirm it shows what you need.")


def cmd_commons(title, name):
    if not title.startswith("File:"):
        title = "File:" + title
    info = file_info(title)
    lic = info["license"]
    if not OK_LICENSE.match(lic) or re.search(r"\b(nc|nd)\b", lic, re.I):
        sys.exit(f"Refused: license \"{lic}\" is not CC0 / public domain / CC BY / CC BY-SA.")
    path, w, h = save_jpeg(fetch(info["thumb"]), name)
    credit = f'Photo: {info["author"]} / Wikimedia Commons, {lic}'
    record(path.name, {"source": info["page"], "author": info["author"], "license": lic,
                       "license_url": info["license_url"], "credit": credit})
    print(f"Saved public/images/blog/{path.name} ({w}x{h}, {path.stat().st_size // 1024} KB)")
    print(f"src:    {SITE}/images/blog/{path.name}")
    print(f"credit: {credit}")
    print(f"source: {info['page']}")


def cmd_item(slug, name):
    url = f"{SITE}/download/{slug}"
    html = fetch(url).decode("utf-8", "replace")
    m = re.search(r'<meta property="og:image" content="([^"]+)"', html)
    t = re.search(r'<meta property="og:title" content="([^"]+)"', html)
    if not m:
        sys.exit(f"No og:image on {url}")
    title = unescape(t.group(1)).split(" | ")[0] if t else slug
    path, w, h = save_jpeg(fetch(m.group(1)), name)
    credit = f"Preview: {title} (free download on MakerDownloads)"
    record(path.name, {"source": url, "author": "MakerDownloads library", "license": "Library preview image",
                       "license_url": "", "credit": credit})
    print(f"Saved public/images/blog/{path.name} ({w}x{h}, {path.stat().st_size // 1024} KB)")
    print(f"src:    {SITE}/images/blog/{path.name}")
    print(f"credit: {credit}  (link the caption to {url})")


if __name__ == "__main__":
    if len(sys.argv) >= 3 and sys.argv[1] == "search":
        cmd_search(" ".join(sys.argv[2:]))
    elif len(sys.argv) == 4 and sys.argv[1] == "commons":
        cmd_commons(sys.argv[2], sys.argv[3])
    elif len(sys.argv) == 4 and sys.argv[1] == "item":
        cmd_item(sys.argv[2], sys.argv[3])
    else:
        print(__doc__)
        sys.exit(1)
