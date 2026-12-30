#!/usr/bin/env python3
"""Turn the scanned pack list (items_v2.csv + thumbs.csv) into a site-ready list (items_v3.csv):
clean titles (no years, no junk), a subcategory for every pack, non-shirt graphics moved to their
own category, a wider trademark net, and the download buttons each pack should get.

Only rows marked ready in items_v2 are considered. Output status:
  ready       -> can be imported as a draft
  no image    -> ready but has no thumbnail (imported last, or skipped)
  HOLD (...)  -> trademark / brand name: needs a decision first
"""
import csv, os, re, sys
from collections import Counter, defaultdict
from pathlib import Path

LIB = Path("/srv/library")
SCAN = LIB / "_scan"

# ---------------------------------------------------------------- titles
GENERIC = {
    "stl", "stls", "stl files", "supported", "unsupported", "presupported", "pre supported", "pre-supported",
    "files", "file", "graphic", "graphics", "design", "designs", "images", "image", "png", "svg", "eps", "ai",
    "pdf", "psd", "jpg", "dxf", "obj", "lys", "chitubox", "print", "prints", "models", "model", "parts",
    "new folder", "folder", "misc", "other", "others", "extra", "extras", "bonus", "base", "bases",
    "release", "renders", "preview", "previews", "readme", "source", "vector", "vectors", "bundle",
    "rar archives", "rar", "zip", "split", "unsplit", "merged", "complete", "full", "pack", "set", "inch",
    "base numbers", "t shirt", "t shirts", "tshirt", "tee", "shirt", "shirts", "temp", "test", "edited", "ed",
    "metric", "metic", "inch", "inches", "mm", "laser", "router", "cnc", "dxf&eps", "dxf eps", "old", "svg png",
    "mini", "minis", "table top minis", "tabletop minis", "miniatures", "all miniatures images", "raw", "bundle",
}
MONTHS = ("january february march april may june july august september october november december "
          "jan feb mar apr jun jul aug sep sept oct nov dec dic ene").split()
MONTH_RE = "|".join(MONTHS)
SMALL = {"a", "an", "and", "as", "at", "by", "for", "from", "in", "of", "on", "or", "the", "to", "with", "vs"}


NOISE_WORDS = {"t", "shirt", "shirts", "tshirt", "tee", "tees", "design", "designs", "formats", "format", "and", "ai",
               "eps", "cdr", "svg", "png", "pdf", "dxf", "jpg", "psd", "collection", "files", "file", "bundle",
               "pack", "vector", "vectors", "set", "editable", "magnificent", "premium", "high", "quality", "hq",
               "best", "top", "mega", "giga", "super", "big", "new", "of", "the", "for", "in", "with", "ready",
               "print", "printable", "graphics", "graphic", "000", "100", "1000"}


def split_camel(s):
    s = re.sub(r"(?<=[a-z])(?=[A-Z])", " ", s)
    return re.sub(r"(?<=[A-Z])(?=[A-Z][a-z])", " ", s)


def clean(t):
    t = re.sub(r"-?\d{8}T\d{6}Z-\d{3}", "", t)                  # Google Drive export suffix
    t = re.sub(r"\.(rar|7z|zip)$", "", t, flags=re.I)
    t = re.sub(r"^(coming soon|new|wip|old)\s*[-:]\s*", "", t, flags=re.I)
    t = re.sub(r"^\d{5,}[-_ ]+", "", t)                        # 1421006-reggae
    t = re.sub(r"^\d{1,3}[ ._-]+(?=[A-Za-z])", "", t)          # 02 Butcher, 877 Mortis
    t = re.sub(r"(\w)[ _]S[ _]DAY\b", r"\1's Day", t, flags=re.I)        # FATHER S DAY
    t = t.replace("_", " ").replace("+", " ")
    t = re.sub(r"(?<=\w)-(?=\w)", " ", t)
    t = split_camel(t)
    t = re.sub(r"\b(19|20)\d{2}[-_. ]?(0[1-9]|1[0-2])\b", " ", t)  # 2021-04
    t = re.sub(rf"\b({MONTH_RE})\.?\s*(19|20)?\d{{2,4}}\b", " ", t, flags=re.I)  # March 2020, Dic2020
    t = re.sub(r"\b(19|20)\d{2}\b", " ", t)                     # bare years
    t = re.sub(r"\b(pre[- ]?)?(un)?supported\b", " ", t, flags=re.I)
    t = re.sub(r"\b(planet ?stl|stl miniatures|stls?)\b", " ", t, flags=re.I)
    t = re.sub(r"\(\s*\d+\s*\)", " ", t)                        # FATHER S DAY (6)
    t = re.sub(r"\s+", " ", t).strip(" -–_.,:;&")
    t = re.sub(r"\b(Tee|T Shirt|Tshirt)\s*(Bundle|Designs?)\s*\d*$", r"T-Shirt Designs", t, flags=re.I)
    t = " ".join(w.capitalize() if (len(w) > 3 and w.isupper() and w.isalpha()) else w for w in t.split())
    if t and (t.islower() or t.isupper() or sum(w[:1].isupper() for w in t.split()) < len(t.split()) / 2):
        words = t.lower().split()
        t = " ".join(w if (i and w in SMALL) else w[:1].upper() + w[1:] for i, w in enumerate(words))
    return t.strip()


def generic(t):
    l = t.lower().strip()
    return (not l or len(l) < 3 or l in GENERIC or re.fullmatch(r"mini \(?\d+\)?", l)
            or re.fullmatch(rf"({MONTH_RE})( \d+)?", l) or re.fullmatch(r"[\d .()-]+", l)
            or re.fullmatch(r"(part|vol|volume|set|pack) ?\d+", l)
            or re.fullmatch(r"[a-z]{0,3}\d{5,}", l)
            or all(w in NOISE_WORDS for w in re.split(r"[^a-z0-9']+", l) if w and not w.isdigit()))


def subfolder_names(path, limit=40):
    """Meaningful sub-folder names one or two levels down (for packs whose own name says nothing)."""
    out = []
    base = LIB / path
    try:
        for d in sorted(base.iterdir()):
            if d.is_dir() and not d.name.startswith((".", "__")):
                c = clean(d.name)
                if generic(c):
                    for d2 in sorted(d.iterdir()) if d.is_dir() else []:
                        if d2.is_dir() and not generic(clean(d2.name)):
                            out.append(clean(d2.name))
                else:
                    out.append(c)
            if len(out) >= limit:
                break
    except OSError:
        pass
    seen, uniq = set(), []
    for n in out:
        if n.lower() not in seen:
            seen.add(n.lower()); uniq.append(n)
    return uniq


def file_stems(path, limit=200):
    names = []
    for dp, dn, fn in os.walk(LIB / path):
        for f in fn:
            names.append(Path(f).stem)
        if len(names) >= limit:
            break
    return names


def best_title(row):
    raw = row["title"]
    t = clean(raw)
    if not generic(t):
        return t, "name"
    parts = row["path"].split("/")[1:]                         # drop the library root
    for p in reversed(parts[:-1]):
        c = clean(p)
        if not generic(c) and c.lower() not in ("tabletop & miniatures", "tabletop miniatures"):
            sub = subfolder_names(row["path"], 3)
            return (f"{c} – {sub[0]}" if sub and len(f"{c} – {sub[0]}") <= 60 else c), "parent"
    sub = subfolder_names(row["path"])
    if sub:
        if len(sub) == 1:
            return sub[0], "subfolder"
        two = f"{sub[0]} & {sub[1]}"
        return (two + (" and More" if len(sub) > 2 else "")), "subfolders"
    stems = Counter(clean(s) for s in file_stems(row["path"]) if not generic(clean(s)))
    if stems:
        return stems.most_common(1)[0][0], "files"
    return t or raw, "fallback"


# ---------------------------------------------------------------- categories
def has(text, words):
    return any(re.search(rf"(?<![a-z]){w}(?![a-z])", text) for w in words)


MINI_RULES = [
    ("Bases", ["base", "bases", "basing", "base toppers?"]),
    ("Terrain & Scenery", ["terrain", "scenery", "tiles?", "buildings?", "house", "houses", "towers?", "walls?",
                           "ruins?", "bridges?", "dungeons?", "tavern", "castle", "fort", "fortress", "trees?",
                           "rocks?", "platforms?", "geysers?", "modular", "crates?", "barrels?", "props", "furniture",
                           "village", "temple", "gates?", "fences?", "statues?", "galleon", "market", "shop",
                           "farm", "camp", "cave", "mine", "mining", "outpost", "bunker", "barricades?", "scatter",
                           "countryside", "savanna", "desert", "axolote", "openlock", "printed scenery", "printable scenery",
                           "dice towers?", "dhow", "rivers?", "roads?", "field generator", "dungeon tiles", "swamp", "jungle", "forest", "graveyard", "altar",
                           "ship", "boat", "throne", "pillars?", "stairs", "doors?", "well", "wagon"]),
    ("Vehicles & Mechs", ["tank", "tankk", "vehicles?", "mechs?", "walker", "warwalker", "truck", "car", "jeep",
                          "aircraft", "plane", "bike", "dropship", "apc", "artillery", "cannon"]),
    ("Historical", ["ww1", "ww2", "wwi", "wwii", "napoleonic", "roman", "romans", "samurai", "sapeurs", "russe",
                    "soviet", "german", "wehrmacht", "us army", "british", "french", "fr", "colonial", "pirates?",
                    "musketeers?", "spartans?", "greek", "egyptian", "medieval knights", "ashigaru", "cowboys?",
                    "wild west", "dp28", "historical", "vietnam", "korea", "m113", "sherman", "panzer", "flamethrower", "lance flamme"]),
    ("Sci-Fi", ["sci ?fi", "scifi", "space", "marines?", "cyber", "cyberpunk", "robots?", "androids?", "aliens?",
                "troopers?", "imperial", "imperator", "korp", "laser", "futuristic", "galactic", "orbital",
                "mutants?", "post apocalyptic", "alien", "aliens", "mecha", "jrpg", "commissar", "commisar", "incursor", "drones?", "power armou?r",
                "sentinel", "battlesuit", "clone"]),
    ("Monsters & Creatures", ["dragons?", "demons?", "demonic", "beasts?", "monsters?", "creatures?", "hounds?",
                              "hellhound", "flamehound", "trolls?", "ogres?", "giants?", "zombies?", "skeletons?",
                              "undead", "spiders?", "wolf", "wolves", "werewolf", "werewolves", "golems?", "hydra",
                              "scarabs?", "fungi", "worms?", "kraken", "wyverns?", "griffons?", "basilisk", "chimera",
                              "minotaurs?", "elementals?", "vampires?", "ghouls?", "ghosts?", "liches?", "wraiths?",
                              "abominations?", "horrors?", "tentacles?", "insects?", "rats?", "bears?", "dinosaurs?",
                              "raptors?", "serpents?", "snakes?", "beholders?", "slimes?", "mimics?", "harpy",
                              "harpies", "gargoyles?", "imps?", "devils?", "fiends?", "goblins?", "orcs?", "kobolds?"]),
]
SHIRT_RULES = [
    ("Holidays", ["christmas", "xmas", "halloween", "easter", "valentines?", "thanksgiving", "st patrick",
                  "patricks", "new year", "4th of july", "independence", "snowman", "santa", "hanukkah",
                  "holiday", "holidays", "spooky", "pumpkin", "witch", "cinco de mayo", "memorial day"]),
    ("Family & Occasions", ["mom", "moms", "mother", "mothers", "mama", "dad", "dads", "father", "fathers",
                            "papa", "grandma", "grandpa", "family", "baby", "kids", "sister", "brother", "wife",
                            "husband", "baptism", "communion", "confirmation", "wedding", "bride", "birthday",
                            "school", "teacher", "graduation", "girls?", "boys?", "love"]),
    ("Animals & Pets", ["dogs?", "dogloversbundle", "dog lovers", "cats?", "horses?", "animals?", "pets?", "birds?",
                        "wolf", "bears?", "lions?", "tigers?", "deer", "owls?", "eagles?", "unicorns?", "puppy",
                        "kitten", "paw", "chicken", "cow"]),
    ("Music", ["music", "hip ?hop", "rock", "reggae", "country music", "bands?", "dj", "guitar", "rap", "rapper",
               "jazz", "metal", "punk", "concert", "vinyl", "hiphop"]),
    ("Sports & Outdoors", ["sports?", "football", "soccer", "basketball", "baseball", "golf", "hunting", "hunter",
                           "fishing", "camping", "gym", "fitness", "hiking", "outdoors?", "mountains?", "surf",
                           "surfing", "skate", "bikers?", "motocross", "racing", "boxing", "yoga", "run",
                           "running", "adventure", "beach", "summer"]),
    ("Jobs & Hobbies", ["nurse", "nursing", "doctor", "trucker", "truck driver", "firefighter", "police", "mechanic",
                        "gamer", "gaming", "coffee", "beer", "wine", "engineer", "farmer", "chef", "cooking",
                        "teacher", "veteran", "military", "army", "electrician", "plumber", "welder", "lineman"]),
    ("Vintage & Retro", ["vintage", "retro", "old school", "classic", "80s", "90s", "70s", "grunge", "distressed"]),
    ("Mandala & Patterns", ["mandalas?", "patterns?", "ornaments?", "floral", "flowers?", "zentangle", "paisley",
                            "geometric"]),
    ("Funny & Sayings", ["funny", "humor", "humour", "quotes?", "sayings?", "sarcastic", "sarcasm", "jokes?", "puns?",
                         "slogans?", "typography", "lettering", "motivational", "inspirational"]),
    ("Places & Culture", ["usa", "america", "american", "spain", "mexico", "mexican", "italy", "texas", "california",
                          "city", "cities", "travel", "world", "countries", "country", "flag", "flags", "latino",
                          "estampas", "irish", "african", "japan", "japanese", "street art", "graffiti"]),
    ("Skulls & Dark Art", ["skulls?", "skeletons?", "death", "reaper", "gothic", "dark", "demon", "horror", "zombies?",
                           "tattoo", "biker"]),
]
GRAPHICS_RULES = [
    ("Icons & UI", ["icons?", "buttons?", "xbuttons", "ui", "cartelle", "applicazioni", "folders?", "cursors?",
                    "widgets?", "macos ?x?", "windows", "dock"]),
    ("Laser Cut & Craft", ["laser", "laser cut", "router", "cnc", "accessories", "3d letters", "3d numbers",
                           "keychains?", "bookmarks?", "earrings?", "bracelets?", "braceletes", "organi[sz]ers?",
                           "gift card", "money holders?", "notebook covers?", "medals?", "card stand", "beard combs?",
                           "400 ornaments", "shadow box", "card holder", "ornaments?", "cricut", "silhouette", "papercut", "paper cut", "3d mandala",
                           "layered"]),
    ("Fonts & Alphabets", ["fonts?", "alphabets?", "letters", "monograms?", "numbers?", "typefaces?"]),
    ("Illustrations & Clip Art", ["illustrations?", "clip ?art", "paintings?", "drawings?", "vectors?", "sketch"]),
]
NOT_A_SHIRT = ["icons?", "buttons?", "xbuttons", "cartelle", "applicazioni", "macos ?x?", "vlc", "media player",
               "wallpapers?", "cursors?", "widgets?", "ui kit", "laser cut", "laser", "router", "cnc", "fonts?", "alphabets?",
               "paintings?", "x ?p ?icandy", "icandy", "accessories", "3d letters", "3d numbers", "keychains?",
               "bookmarks?", "earrings?", "bracelets?", "braceletes", "organi[sz]ers?", "gift card", "money holders?",
               "notebook covers?", "medals?", "card stand", "beard combs?", "400 ornaments", "skins?", "themes?", "base numbers", "inch"]

# Brand / franchise names: held until Matt decides (same idea as the v2 trademark hold, wider net).
TRADEMARKS = ["warhammer", "40k", "eldar", "aeldari", "space marines?", "sisters of battle", "necrons?", "tau",
              "orks", "age of sigmar", "games workshop", "disney", "mickey", "minnie", "pixar", "frozen", "marvel",
              "avengers", "spider ?man", "spiderman", "batman", "superman", "justice league", "dc comics", "star wars",
              "mandalorian", "yoda", "jedi", "sith", "stormtroopers?", "pokemon", "pikachu", "nintendo", "mario",
              "zelda", "harry potter", "hogwarts", "lord of the rings", "lotr", "hobbit", "game of thrones", "nfl",
              "nba", "mlb", "nhl", "nike", "adidas", "coca ?cola", "harley", "simpsons", "looney", "bugs bunny",
              "scooby", "garfield", "sponge ?bob", "lion king", "beatles", "k ?pop", "bts", "mind ?flayers?",
              "beholders?", "dungeons (and|&) dragons", "d&d", "vlc", "apple", "macos ?x?", "windows xp",
              "playstation", "xbox", "fortnite", "minecraft", "among us", "transformers", "power rangers",
              "teenage mutant", "tmnt", "ghostbusters", "jurassic", "godzilla", "alien vs", "predator", "terminator",
              "doctor who", "star trek", "halo", "fallout", "witcher", "dark souls", "elden ring", "diablo",
              "world of warcraft", "warcraft", "overwatch", "league of legends", "one piece", "naruto",
              "dragon ?ball", "attack on titan", "demon slayer", "my little pony", "barbie", "hello kitty",
              "sesame street", "peppa", "paw patrol", "bluey", "grinch", "snoopy", "peanuts",
              "aladdin", "warner bros", "disney", "smurfs", "ratatouille", "little mermaid", "peter pan",
              "football teams", "football shields", "times brasileiros", "times internacionais", "equipos de f",
              "escudos", "dibujos animados", "cartoon characters", "cartoons?", "superheroes", "super heroes",
              "anime", "logos", "loghi", "brands?"]

# Whole folders held back (all Warhammer 40k / Age of Sigmar; their downloads are deferred too).
HOLD_PATHS = ["TableTopMinis/MINI (236)", "TableTopMinis/+Tabletop & Miniatures/Herasy Labs 37",
              "TshirtDesigns/200 000/1/1/800 Characters"]  # 800 Characters: Disney, Warner, Garfield, Smurfs ...

THREE_D = ["stl", "obj", "3mf", "lys", "ctb", "chitubox", "cbddlp", "blend", "fbx", "ztl", "step", "stp", "gcode"]
DESIGN = ["svg", "png", "eps", "ai", "pdf", "psd", "dxf", "dwg", "cdr", "jpg", "jpeg", "tif", "tiff", "webp"]
ARCHIVE = ["rar", "7z", "zip"]
IGNORE = {"txt", "url", "html", "htm", "db", "ini", "nfo", "ds_store", "jfif", "gif", "doc", "docx", "rtf", "lnk",
          "md", "json", "xml", "log", "torrent", "exe", "bat"}


def formats_for(row, category):
    counts = {}
    for tok in (row.get("download_formats") or "").split():
        ext, _, n = tok.partition(":")
        counts[ext.lower()] = int(n or 0)
    if category == "Tabletop Miniatures":
        main = [e for e in THREE_D + ARCHIVE if counts.get(e)]
    else:
        main = [e for e in DESIGN + ARCHIVE if counts.get(e)]
    main.sort(key=lambda e: -counts[e])
    # Split archives (pack.7z.001, .002 ...): one pack in numbered parts. With nothing else in the
    # folder they are the download ("7z", a single button with every part); next to other files
    # the "All files" button already includes them.
    if not main and any(re.fullmatch(r"\d{3}", e) for e in counts):
        main = ["7z"]
    # Every format the pack holds is listed and gets its own button (no cap: a cap of four hid
    # DXF, DWG and CDR on laser-cut packs that ship six or seven formats).
    return main, counts


VARIANT_WORDS = {"supported", "unsupported", "presupported", "pre", "pre-supported", "laser", "router", "cnc",
                 "metric", "metic", "inch", "inches", "mm", "svg", "png", "eps", "dxf", "pdf", "ai", "jpg", "stl", "obj",
                 "lys", "chitubox", "old", "new", "v1", "v2", "split", "unsplit", "merged", "hollow", "solid",
                 "hollowed", "bust", "full", "28mm", "32mm", "35mm", "54mm", "75mm", "dxf&eps", "standard",
                 "layered", "single", "color", "colour", "black", "white", "mono", "with", "without", "base",
                 "bases", "parts", "assembled"}
VARIANT_RE = re.compile(r"(?<![a-z])(pre[ _-]?supported|un[ _-]?supported|supported)(?![a-z])", re.I)


def variant_of(row):
    m = VARIANT_RE.findall(row["path"].split("/")[-1]) or VARIANT_RE.findall(row["path"])
    if not m:
        return ""
    v = re.sub(r"[ _-]", "", m[-1].lower())
    return {"presupported": "Pre-supported", "unsupported": "Unsupported", "supported": "Supported"}[v]


def classify(row):
    title, how = best_title(row)
    text = " " + " ".join([title, row["title"], row["path"]]).lower().replace("_", " ").replace("-", " ") + " "
    status = "ready"
    if any(row["path"].startswith(p) for p in HOLD_PATHS):
        status = "HOLD (trademark: " + ("characters" if "800 Characters" in row["path"] else "warhammer") + ")"
    elif "250000+ fonts, svgs & icons" in row["path"].lower():
        status = "HOLD (license: old icon & font collection)"
    hold = None if status != "ready" else next((w for w in TRADEMARKS if has(text, [w])), None)
    if hold:
        status = f"HOLD (trademark: {re.sub(r'[^a-z0-9& ]', '', hold)})"
    cat = row["category"]
    if cat == "Tabletop Miniatures":
        sub = next((n for n, words in MINI_RULES if has(text, words)), "Fantasy Heroes & NPCs")
    else:
        if has(text, NOT_A_SHIRT):
            cat = "Graphics & Icons"
            sub = next((n for n, words in GRAPHICS_RULES if has(text, words)), "Illustrations & Clip Art")
        else:
            cat = "T-Shirt Designs"
            sub = next((n for n, words in SHIRT_RULES if has(text, words)), "Illustrations & Art")
    fmts, counts = formats_for(row, cat)
    return title, how, cat, sub, status, fmts, counts


TELL_NOISE = VARIANT_WORDS | {"t", "shirt", "shirts", "tshirt", "designs", "design", "formats", "format", "and",
                              "cdr", "collection", "files", "file", "bundle", "pack", "vector", "vectors", "set"}


def meaningful_tell(x, title):
    if not x or generic(x):
        return False
    words = [w for w in re.split(r"[^a-z0-9']+", x.lower()) if w and not w.isdigit()]
    rest = [w for w in words if w not in TELL_NOISE]
    norm = lambda z: re.sub(r"[^a-z]", "", z.lower())
    return bool(rest) and norm(x) not in norm(title) and norm(title) not in norm(x)


JUNK = {".ds_store", "thumbs.db", "desktop.ini"}
DRIVE = re.compile(r"-?\d{8}T\d{6}Z-\d{3}")
MINI_DIR = re.compile(r"MINI \(\d+\)/")
OVERRIDES = Path(__file__).with_name("overrides.csv")


def live(o):
    return o["status"] in ("ready", "no image")


def own_files(path):
    try:
        return any(f.is_file() and f.name.lower() not in JUNK and not f.name.startswith("._")
                   for f in (LIB / path).iterdir())
    except OSError:
        return False


def strip_variant(x):
    toks = [t for t in re.split(r"[^a-z0-9]+", x.lower()) if t]
    return " ".join(t for t in toks if t not in VARIANT_WORDS), [t for t in toks if t in VARIANT_WORDS]


def variant_label(words):
    words = list(dict.fromkeys(words))                                    # "supported · supported" -> once
    label = " · ".join(w.capitalize() for w in words)
    return (label.replace("Pre · Supported", "Pre-supported").replace("Un · Supported", "Unsupported")
            or "Standard")


def group_packs(out, all_paths):
    """One site item per real pack:
      1. collection folders (only other packs inside, no files of their own) are skipped;
      2. Google Drive export parts (-001/-002), even in different MINI folders, become one item
         with a button per part;
      3. exact copies (same folder name, file count and size) are skipped as duplicates;
      4. same name in a category: versions of one design (supported/unsupported, laser/router,
         metric/inch ...) become one item with a button per version; different designs get the
         folder name that tells them apart."""
    for o in out:
        o["group_id"] = o["id"]; o["role"] = "single"; o["variant_label"] = ""
    size = lambda o: float(o["size_mb"] or 0)

    for o in out:
        if live(o) and any(p.startswith(o["path"] + "/") for p in all_paths) and not own_files(o["path"]):
            o["status"] = "skip (collection folder)"

    parts = defaultdict(list)
    for o in out:
        if live(o) and DRIVE.search(o["path"]):
            parts[MINI_DIR.sub("", DRIVE.sub("", o["path"]))].append(o)
    for g in parts.values():
        if len(g) > 1:
            g.sort(key=lambda o: -size(o))
            for o in g:
                o["group_id"] = g[0]["id"]; o["role"] = "merge"

    copies = defaultdict(list)
    for o in out:
        if live(o) and o["role"] == "single":
            copies[(clean(o["path"].split("/")[-1]).lower(), o["files"], round(size(o)))].append(o)
    for g in copies.values():
        if len(g) > 1:
            g.sort(key=lambda o: (len(o["path"]), o["path"]))
            for o in g[1:]:
                o["status"] = f"duplicate of {g[0]['id']}"

    groups = defaultdict(list)
    for o in out:
        if live(o) and o["role"] == "single":
            groups[(o["category"], o["key"])].append(o)
    for g in groups.values():
        if len(g) < 2:
            continue
        g.sort(key=lambda o: -size(o))
        paths = [o["path"].split("/") for o in g]
        pre = 0
        while all(len(p) > pre for p in paths) and len({p[pre] for p in paths}) == 1:
            pre += 1
        suf = 0
        while all(len(p) - suf > pre for p in paths) and len({p[len(p) - 1 - suf] for p in paths}) == 1:
            suf += 1
        diffs = [p[pre:len(p) - suf] for p in paths]
        norms = {tuple(strip_variant(x)[0] for x in d) for d in diffs}
        labels = [variant_label([w for x in d for w in strip_variant(x)[1]]) for d in diffs]
        if len(norms) == 1 and len(set(labels)) == len(g):
            for o, label in zip(g, labels):
                o["group_id"] = g[0]["id"]; o["role"] = "variant"; o["variant_label"] = label
            continue
        for i, (o, d) in enumerate(zip(g, diffs), 1):
            cleaned = [clean(x) for x in d]
            tell = next((x for x in reversed(cleaned) if meaningful_tell(x, o["title"])), "")
            tell = "" if tell and all(w in NOISE_WORDS for w in re.split(r"[^a-z0-9']+", tell.lower()) if w) else tell
            o["title"] = f"{o['title']} – {tell}" if tell else (o["title"] if i == 1 else f"{o['title']} {i}")

    seen = defaultdict(int)
    for o in out:
        if live(o) and o["group_id"] == o["id"]:
            k = (o["category"], o["title"].lower()); seen[k] += 1
            if seen[k] > 1:
                o["title"] = f"{o['title']} {seen[k]}"
    for o in out:
        if o["role"] in ("variant", "merge") and o["group_id"] != o["id"]:
            o["status"] = f"{o['role']} of {o['group_id']}"


def apply_overrides(out):
    """Hand corrections in overrides.csv (path, title, category, subcategory, status, join, variant_label).
    Empty cells leave the value alone; join = path of the pack this one becomes a version of."""
    if not OVERRIDES.exists():
        return
    by_path = {o["path"]: o for o in out}
    for r in csv.DictReader(open(OVERRIDES, encoding="utf-8")):
        o = by_path.get(r["path"].strip())
        if not o:
            print("override: no pack at", r["path"]); continue
        for k in ("title", "category", "subcategory", "status", "variant_label"):
            if r.get(k, "").strip():
                o[k] = r[k].strip()
        if r.get("join", "").strip():
            lead = by_path.get(r["join"].strip())
            if lead:
                lead["role"] = lead["role"] if lead["role"] != "single" else "variant"
                o["group_id"] = lead["id"]; o["role"] = "variant"; o["status"] = f"variant of {lead['id']}"


def main():
    thumbs = {r["path"]: r for r in csv.DictReader(open(SCAN / "thumbs.csv", encoding="utf-8-sig"))}
    every = list(csv.DictReader(open(SCAN / "items_v2.csv", encoding="utf-8-sig")))
    all_paths = [r["path"] for r in every]
    rows = [r for r in every if r["status"] == "ready"]
    out = []
    for r in rows:
        title, how, cat, sub, status, fmts, counts = classify(r)
        th = thumbs.get(r["path"], {})
        shots = int(th.get("screenshots") or 0)
        if not fmts:
            status = "skip (no usable files)"
        elif status == "ready" and (not th or th.get("source") == "NO IMAGE"):
            status = "no image"
        out.append({"id": r["id"], "status": status, "key": title.lower(), "variant": variant_of(r), "category": cat, "subcategory": sub, "title": title,
                    "title_from": how, "original": r["title"], "path": r["path"], "files": r["files"],
                    "size_mb": r["size_mb"], "formats": " ".join(fmts),
                    "format_counts": " ".join(f"{k}:{v}" for k, v in sorted(counts.items(), key=lambda kv: -kv[1])),
                    "thumb_key": th.get("key", ""), "screenshots": shots, "group": r["group"]})
    group_packs(out, all_paths)
    apply_overrides(out)
    with open(SCAN / "items_v3.csv", "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=list(out[0].keys()))
        w.writeheader(); w.writerows(out)
    print("rows:", len(out))
    print("status:", Counter(o["status"] if not o["status"].startswith("HOLD") else "HOLD" for o in out))
    print("holds:", Counter(o["status"] for o in out if o["status"].startswith("HOLD")).most_common(15))
    for cat in ("Tabletop Miniatures", "T-Shirt Designs", "Graphics & Icons"):
        print(cat, Counter(o["subcategory"] for o in out if o["category"] == cat and o["status"] == "ready").most_common())
    print("title source:", Counter(o["title_from"] for o in out))
    print("no formats:", sum(1 for o in out if not o["formats"]))
    print("roles:", Counter(o["role"] for o in out))


if __name__ == "__main__":
    main()
