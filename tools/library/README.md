# Library tools (makerdownloads.com only)

Python scripts run on the server (as root) against the download library in `/srv/library`.
Their working files go to `/srv/library/_scan`.

- `classify.py` — turns `items_v2.csv` + `thumbs.csv` into `items_v3.csv`: clean titles (no years),
  category/subcategory, trademark and licence holds, download formats, and grouping of supported/
  unsupported versions and split Drive exports.

The site import itself is `php artisan library:import` (see `app/Console/Commands/LibraryImport.php`).
- `overrides.csv` — hand corrections applied last by `classify.py`, keyed by library path:
  `title`, `category`, `subcategory`, `status` (e.g. `skip (...)` or `HOLD (...)`), `join` (path of the
  pack this one becomes a download option of) and `variant_label` (that button's name). Empty cells
  leave the value alone.
- `make_thumbs.py` — thumbnails and screenshots per pack in `/srv/library/_thumbs/<key>/`.
