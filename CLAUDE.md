# makerdownloads.com — notes for Claude

This repo is makerdownloads.com's own copy of the DigitalDownloads script (copied from
`mattriedl/DigitalDownloads` with full history on 2026-12-08). Pushes to `main` here deploy
to makerdownloads.com only. Site-specific work (library import, content tooling) lives here;
generic script fixes can be ported back to DigitalDownloads, which stays the starting point
for new sites.

- Blog: articles live in the repo (`content/blog/posts.json`, `content/blog/posts/<slug>.html`,
  photos in `public/images/blog/` with credits in `content/blog/images.json`). Deploys and the
  scheduler run `php artisan blog:sync`, which upserts only those slugs (admin-written posts are
  never touched). `php artisan blog:check <slug> --live` must end "Problems: 0" before pushing.
  Rules: `docs/blog/WRITING-GUIDE.md`; backlog: `docs/blog/topics.md`. A scheduled task writes
  two articles a week.

# DigitalDownloads — notes for Claude

Download portal script. One codebase deployed as **separate installs per domain** (own DB,
admin, content). Never add cross-site/multi-tenant logic; anything that differs per site is
a setting (`App\Support\Settings`, `setting('key')`) or database content.

- Laravel 13, PHP 8.3+ locally, 8.5 on the server, MySQL 8 in production, SQLite in tests.
- Full-text search: MySQL `FULLTEXT` index on items; `Item::scopeSearch` falls back to LIKE
  on SQLite. Guard any MySQL-only schema with `DB::getDriverName() === 'mysql'`.
- New per-site defaults go in `DefaultsSeeder` (idempotent; runs on every deploy; must
  never overwrite admin changes).
- Payment gateways exist but stay `is_enabled = false` until memberships launch.
- Content standards for SEO fields: `seo_title` ≤ 70 chars, `seo_description` 150–160 chars,
  no years in titles/H1s/descriptions.
- Most items are external links (`item_links.type = external`); downloads go through a
  countdown/ad page, and a nightly checker flags dead links.
- Deploy: push to `main`; server cron runs `deploy/deploy-all.sh` for every domain in
  `/etc/digitaldownloads/sites`.
- Run `php artisan test` before pushing.
- Never register Eloquent events (`Item::saved(...)`) from a service provider: it stops the
  model's own `booted()` hooks from registering. Use a model trait (`FlushesSiteCache`).
- Cached model data (homepage, nav) needs its class in `config/cache.php`
  `serializable_classes`; bump the cache key (`home_page_v2`) when its shape changes.
- `<x-icon>` belongs to blade-icons (Filament); site icons are `<x-ui-icon>`.
- Public models (Item, Category, Post, Page) use `HasPublicUrl`: a slug change writes a 301
  `Redirect` and publishing queues an IndexNow ping (only sent when `APP_ENV=production`).
  Old slugs on bound routes reach the redirect via the 404 handler in `bootstrap/app.php`.
- Uploaded images are shown through `Images::url($path, $width)` (WebP copies in
  `storage/app/public/resized`); `robots.txt` and the sitemaps are routes, not files in `public/`.
- Rich text from the admin is printed with `safe_html()` (sanitized): editors aren't admins.
  Only admin-only settings/ad code are printed raw.
- Error pages: 500/503 are standalone (no DB, settings or Vite); the rest use `errors._message`.
  Deploys use `artisan down --render="errors::503"`.
- Backups: `deploy/backup-all.sh` (`dd-backup`, nightly cron from `install_scripts`); the
  backup includes `.env` because APP_KEY decrypts the encrypted settings.
- Tests pass on SQLite and MySQL; don't assume auto-increment IDs in tests.
- `search_engines_blocked` setting (`site:install --hidden`) hides test/staging installs:
  noindex meta + X-Robots-Tag on every response, robots.txt `Disallow: /`, no IndexNow.
- Themes (`App\Support\Themes`, setting `site_theme`): midnight / studio / graphite / sage / aubergine. Tokens live in
  `[data-theme]` blocks in app.css; the download page has one view per theme in
  `items/countdown/{theme}.blade.php`. Staff can preview with `?preview_theme=`. Midnight alone
  uses the `theme` color mode and `primary_color`.
- New ad zones get one BannerPromote starter ad once (`bannerpromote_seeded_zones`); ads an admin
  removes are never re-added. Keep ads labeled and clear of the download button (ad-network rules).
- `<x-member-cta>` (card/strip/inline) shows only to non-members when plans are on offer.
- Every download page includes `_report-link` (opens `items/_report-dialog`, which sends the link id and returns to the page) and its own `<x-member-cta>` variant.
