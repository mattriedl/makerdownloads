# Library tools (makerdownloads.com only)

Python scripts run on the server (as root) against the download library in `/srv/library`.
Their working files go to `/srv/library/_scan`.

- `classify.py` — turns `items_v2.csv` + `thumbs.csv` into `items_v3.csv`: clean titles (no years),
  category/subcategory, trademark and licence holds, download formats, and grouping of supported/
  unsupported versions and split Drive exports.

The site import itself is `php artisan library:import` (see `app/Console/Commands/LibraryImport.php`).
