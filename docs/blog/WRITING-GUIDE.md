# MakerDownloads blog — writing guide

The rulebook for the scheduled blog task (and anyone writing for the blog). Follow it exactly.
Same SEO strategy as Matt's other sites (oregoninformation.com and the state sites), adapted to a
download library for makers.

## 0. Quality first

makerdownloads.com is a free download library for makers: 3D printing STL files (tabletop
miniatures, terrain, bases), CNC models (relief carvings, headboards, corbels), laser-cut and craft
files, T-shirt designs and graphics. Visitors are hobbyists with a 3D printer, CNC router, laser
cutter or cutting machine. The blog exists to answer what they search for, honestly and better than
page one, and to send them to the right files in the library.

- **Information gain or nothing.** Before writing, open the top 3-5 results for the primary keyword
  and write down at least 3 things this article will add that they lack (a clearer comparison, real
  settings from a manufacturer's documentation, a license explanation, a step most guides skip, a
  curated set of matching files from our library). If you can't find 3, pick another topic.
- **Refresh beats repeat.** If an existing article already targets the intent, improve it instead of
  writing a near-duplicate: update facts, add sections, keep the slug, set `"updated"` to today.
  A refresh counts as the run's article.
- **Never invent** statistics, prices, print settings, test results, reviews, quotes, personal
  experiences or product specs. Every specific claim comes from a source you opened during the run.
  If you can't verify something, leave it out or tell readers what to check.
- **Library links must be real and relevant.** Only link items and categories that exist on the
  live site and genuinely match the topic. Check them with `blog:check --live`.
- **Be honest about licenses.** The library's items are offered for personal use unless an item page
  says otherwise. Never claim files are free for commercial use, never tell readers they may sell
  prints, and never imply official licensing of a brand. Explain licenses in general terms (link
  Creative Commons for CC licenses) and tell readers to check each file's own terms.
- **Never** write about weapons or weapon parts (guns, "ghost guns", Glock parts, auto sears,
  suppressors), even if the keyword data shows volume. `blog:check` blocks these words.
- **No trademarked characters or brands as topics** (Disney, Pokémon, Warhammer/Games Workshop,
  Star Wars, Marvel...). Don't target "free <brand> STL/SVG" keywords: they lead to pirated files.
  Never link to piracy sites, file lockers or "leaked" pack sites.
- **Safety is part of the answer.** Resin is a skin and eye irritant and needs gloves and
  ventilation (cite the resin maker's SDS or a government source). Never tell readers to laser-cut
  PVC, vinyl or anything containing chlorine. Say when a respirator, dust collection or eye
  protection is needed.
- Plain, friendly US English. Short paragraphs. No hype ("ultimate", "game-changer"), no filler, no
  "In today's world". Write for a hobbyist who wants the answer and then the files.

## 1. Choosing the topic and keywords

Tools: OpenSEO project **makerdownloads.com**, projectId `cecedc9a-86c1-48c8-9edb-64effc27ba95`
(Search Console is connected). Spend about 150-400 credits per article; never more than 2,000.

1. Read `docs/blog/topics.md` (published list, backlog, seasonal plan) and the `keywords` of every
   entry in `content/blog/posts.json`. Never reuse a primary keyword or search intent
   (`blog:check` enforces unique primary keywords).
2. Seasonal topics publish **2-6 weeks before their peak** (see the seasonal plan in topics.md).
3. Otherwise take the highest backlog row that fits the library. Check fit first: the library must
   have at least 6 relevant items or 2 relevant categories to link (browse
   https://makerdownloads.com/sitemaps/categories.xml and https://makerdownloads.com/search?q=<term>).
   Skip rows marked "needs library fit" until it has them.
4. Confirm with OpenSEO: `research_keywords` (1-3 seeds) or `get_keyword_metrics` on a shortlist,
   `get_search_console_performance` for queries the site already gets impressions for, and
   `get_serp_results` for the primary keyword to see who ranks and what they miss.
5. Choose **1 primary keyword** (real demand, KD preferably under 30, page one beatable: forums,
   thin listicles, old posts) and **4-9 long-tail secondary keywords/questions** with the same intent.
6. **Evergreen:** no years in the slug, title, seo_title, description or keywords.
7. Add good new keyword ideas you found to the topics.md backlog with volume and KD.

## 2. Research and facts

- Primary sources first: printer and resin manufacturers' documentation and SDS sheets (Prusa
  Knowledge Base, Elegoo, Anycubic, Formlabs, Bambu Lab wiki), slicer docs (PrusaSlicer, Cura,
  Lychee, Chitubox), software vendors (Autodesk, FreeCAD, Blender, Inkscape, Vectric, Carveco,
  LightBurn, Cricut Help), standards and file-format specs (Library of Congress format
  descriptions, 3MF Consortium), Creative Commons, U.S. Copyright Office, OSHA, EPA, CPSC, NIOSH,
  university makerspace safety pages.
- Every number (temperatures, layer heights, exposure times, bit sizes, prices) comes from a source
  you opened during the run, and the text says where it comes from. Ranges beat single magic numbers.
- Don't rank or recommend specific products as "best" unless you cite who says so and why.
  Never write fake hands-on testing.

## 3. File format

An article is three things in the repo:

1. **Metadata**: an entry appended to `content/blog/posts.json` (a JSON list, 2-space indent):

```json
{
  "slug": "free-laser-cut-files",
  "title": "Free Laser Cut Files: Where to Find Them and How to Use Them",
  "seo_title": "Free Laser Cut Files: Where to Find and How to Use",
  "description": "150-160 characters that answer the search and make people click. No years.",
  "excerpt": "Optional card text, max 300 characters. Defaults to the description.",
  "category": "CNC & Laser",
  "date": "YYYY-MM-DD",
  "keywords": ["free laser cut files", "free laser cut svg files", "free svg files for laser engraving", "..."],
  "hero": {"file": "free-laser-cut-files-hero.jpg", "alt": "What the photo shows", "credit": "Photo: Author / Wikimedia Commons, CC BY-SA 4.0"},
  "faq": [
    {"question": "A real question people search?", "answer": "Plain-text answer, 1-3 sentences."}
  ]
}
```

- `category` is one of: **3D Printing**, **Tabletop Miniatures**, **CNC & Laser**,
  **Crafts & Print Designs**, **Guides & How-Tos**.
- `seo_title` 60 characters or fewer; `description` 150-160 characters; `keywords[0]` is the
  primary keyword, lowercase. `date` is today in America/Los_Angeles. On a refresh, keep `date`
  and add `"updated": "YYYY-MM-DD"`.
- `faq`: 4-8 entries, plain text. The page renders them (with FAQPage schema) after the article,
  so **don't** write an FAQ section in the body.
- Optional `"status": "draft"` hides a post again (the sync unpublishes it).

2. **Body**: `content/blog/posts/<slug>.html` (an HTML fragment; the page adds the H1 title, date,
   hero photo, table of contents, FAQ and related posts):

```html
<p>Two or three sentences that answer the search, with the <strong>primary keyword</strong> bolded in the first 100 words.</p>

<aside class="quick-answer"><p><strong>Quick answer:</strong> the short version in 2-4 sentences or a short list.</p></aside>

<h2 id="where-to-find-free-laser-cut-files">Where can you find free laser cut files?</h2>
<p>...</p>

<figure><img src="/images/blog/<file>.jpg" alt="What it shows" loading="lazy"><figcaption>Photo: Author / Wikimedia Commons, CC BY-SA 4.0</figcaption></figure>

<div class="table-wrap"><table>
<thead><tr><th>File type</th><th>Best for</th><th>Opens in</th></tr></thead>
<tbody><tr><td>SVG</td><td>...</td><td>...</td></tr></tbody>
</table></div>
```

- 1,800-3,000 words of body text. 6-12 **question-style H2s**, each with a lowercase-hyphenated
  `id` (the table of contents is built from them); the primary keyword in at least one H2. H3s,
  lists and short paragraphs inside sections. No `<h1>`.
- At least one comparison table, always inside `<div class="table-wrap">`.
- **6+ internal links**, absolute (`https://makerdownloads.com/...`): at least 3 relevant
  `/download/<slug>` or `/category/<slug>` pages, plus other blog posts once they exist
  (`/blog/<slug>`), `/latest`, `/popular`, `/categories`.
- **3+ external sources on different sites** (2+ official or primary: manufacturer docs,
  government, standards bodies), linked inline where the fact is used.
- Allowed markup only: `p h2 h3 ul ol li strong em a table thead tbody tr th td figure img
  figcaption aside blockquote code div.table-wrap`. The page prints the body through a sanitizer;
  `blog:check` fails if anything gets stripped. No scripts, iframes, styles or HTML comments.

3. **Photos**: a hero plus **at least 2 in-article photos**, each in `public/images/blog/` with its
   credit in `content/blog/images.json`. In the body, photos use the site-relative path
   `/images/blog/<file>.jpg` (links stay absolute). Use the helper (it resizes to max 1600 px and records the
   author and license):

```
python3 tools/blog/blog_image.py search "laser cutter"                     # Commons photos with licenses
python3 tools/blog/blog_image.py commons "File:Exact name.jpg" <slug>-hero  # add one (free licenses only)
python3 tools/blog/blog_image.py item <item-slug> <slug>-<name>            # a library item's preview
```

- Wikimedia Commons photos must be CC0, public domain, CC BY or CC BY-SA (the script refuses
  others). Open the file page and make sure the photo shows what the caption says. Never guess a
  license. No photos of identifiable people as the subject, no brand logos as the subject.
- Library previews (`item`) are good in-article images when the article recommends that file:
  link the caption to the item, e.g.
  `<figcaption>Preview: <a href="https://makerdownloads.com/download/<slug>">Item name</a> (free download on MakerDownloads)</figcaption>`.
  Use a Commons photo for the hero when one fits; a library preview is fine when it doesn't.
- Commons rate-limits this environment (HTTP 429). The script waits; if it keeps failing, use
  library previews and say so in the report.
- The `<figcaption>` (and `hero.credit`) uses the credit line the script prints.

## 4. Checks (all must pass before pushing)

```
php artisan blog:check <slug> --live    # must end "Problems: 0"; fix warnings you reasonably can
php artisan blog:check --all            # "Problems: 0"
php artisan test                        # all green
```

Then look at the page like a reader: run `php artisan migrate:fresh --seed --force` on the local
SQLite copy if needed, `php artisan blog:sync`, `php artisan serve --port=8765` in the background,
and open `http://localhost:8765/blog/<slug>` with Playwright at 390px and 1440px wide (launch
Chromium with the HTTPS_PROXY proxy and bypass `localhost,127.0.0.1` if needed): no sideways
scrolling, table scrolls inside its box, photos and captions show, TOC links jump, FAQ opens.
Screenshot both widths and look at them; delete the screenshots (never commit them).
Finally re-read the article once as an editor, checking every fact against its source.

## 5. Publishing

- Pushing to `main` deploys: the server pulls within about 15 minutes, runs `php artisan blog:sync`
  (also scheduled every 15 minutes), and the new post goes live and pings IndexNow by itself.
- Commit only the article files: `content/blog/posts.json`, `content/blog/posts/<slug>.html`,
  `content/blog/images.json`, new `public/images/blog/*.jpg`, `docs/blog/topics.md`.
- Never open a pull request; never push if a check failed.
