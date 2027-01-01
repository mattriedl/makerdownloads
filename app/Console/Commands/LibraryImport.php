<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Models\Tag;
use App\Support\Images;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * makerdownloads.com only: turns the classified library list (tools/library/classify.py ->
 * items_v3.csv) into draft items. Each pack gets its category and subcategory, thumbnail and
 * screenshots, a template description, its tags (file formats) and "library folder" download
 * buttons: one per version (supported/unsupported, laser/router ...), or one per file format plus
 * "All files". Nothing is published: drafts are reviewed in the admin first.
 *
 * Safe to run again: packs whose folder is already linked to an item are skipped.
 */
class LibraryImport extends Command
{
    protected $signature = 'library:import
        {--csv=/srv/library/_scan/items_v3.csv : The classified pack list}
        {--packs=/srv/library/_scan/items_v2.csv : Every pack found by the scan (nested packs are left out of the parent download)}
        {--thumbs=/srv/library/_thumbs : Folder with one sub-folder of webp images per pack}
        {--limit=50 : How many new drafts to create in this run}
        {--category= : Only packs in this top category (e.g. "Tabletop Miniatures")}
        {--with-no-image : Also import packs that have no thumbnail}
        {--ids= : Only these classifier ids (comma separated)}
        {--refresh-images : For packs already imported, replace the thumbnail and screenshots with the current ones}
        {--refresh-text : For packs already imported, re-apply title, category, description and SEO fields from the list}
        {--imported=/srv/library/_scan/imported-paths.txt : Library paths already published (kept up to date by this command)}
        {--schedule-per-day=0 : Instead of drafts, schedule the new items to go live this many per day, spread through the day}
        {--schedule-hours=7-21 : Release window per day (24h, in --schedule-tz)}
        {--schedule-tz=America/Los_Angeles : Time zone of the release window}
        {--dry-run : Show what would be created without saving anything}';

    protected $description = 'Create draft items from the classified download library (makerdownloads.com)';

    /** Shown on buttons and in tags. */
    public const FORMAT_NAMES = [
        'stl' => 'STL', 'obj' => 'OBJ', '3mf' => '3MF', 'lys' => 'Lychee', 'ctb' => 'CTB', 'chitubox' => 'Chitubox',
        'blend' => 'Blender', 'fbx' => 'FBX', 'svg' => 'SVG', 'png' => 'PNG', 'eps' => 'EPS', 'ai' => 'AI',
        'pdf' => 'PDF', 'psd' => 'PSD', 'dxf' => 'DXF', 'dwg' => 'DWG', 'cdr' => 'CDR', 'cbddlp' => 'CBDDLP', 'jpg' => 'JPG', 'jpeg' => 'JPG',
        'tif' => 'TIFF', 'tiff' => 'TIFF', 'webp' => 'WebP', 'rar' => 'RAR', '7z' => '7Z', 'zip' => 'ZIP',
    ];

    private const CATEGORY_ICONS = [
        'Tabletop Miniatures' => 'gamepad', 'Laser Cut Files' => 'scissors', 'T-Shirt Designs' => 'layout', 'Graphics & Icons' => 'photo',
        'CNC Models' => 'cube',
    ];

    /** @var list<string> */
    private array $allPacks = [];

    private ?\Carbon\CarbonImmutable $lastSlot = null;

    /** @var list<string> library paths that already belong to an item */
    private array $imported = [];

    public function handle(): int
    {
        $rows = $this->readCsv($this->option('csv'));
        if ($rows === null) {
            return self::FAILURE;
        }

        $members = [];
        foreach ($rows as $row) {
            if (preg_match('/^(variant|merge) of (\d+)$/', $row['status'], $m)) {
                $members[$m[2]][] = $row;
            }
        }

        // Every pack path, whatever its status: a folder's download never includes a nested pack
        // (it is its own item, or held back).
        $this->allPacks = array_column($this->readCsv($this->option('packs')) ?? $rows, 'path');

        // Packs already on the site: the record of published paths, plus every current folder link
        // (links can move, e.g. to an unpacked copy, so the record is what stays reliable).
        $record = is_readable((string) $this->option('imported')) ? file((string) $this->option('imported'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $this->imported = array_values(array_unique(array_merge(
            $record, ItemLink::where('type', ItemLink::TYPE_FOLDER)->pluck('file_path')->all()
        )));

        $wanted = array_filter(array_map('trim', explode(',', (string) $this->option('ids'))));
        $statuses = $this->option('with-no-image') ? ['ready', 'no image'] : ['ready'];
        $limit = max(1, (int) $this->option('limit'));
        $dry = (bool) $this->option('dry-run');
        $created = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if ($created >= $limit) {
                break;
            }
            if (! in_array($row['status'], $statuses, true)
                || ($wanted && ! in_array($row['id'], $wanted, true))
                || ($this->option('category') && $row['category'] !== $this->option('category'))) {
                continue;
            }
            $existing = ItemLink::where('type', ItemLink::TYPE_FOLDER)->where('file_path', $row['path'])->first();
            if ($existing) {
                $skipped++;
                if ($this->option('refresh-images') && ! $dry && $existing->item) {
                    $this->refreshImages($existing->item, $row['thumb_key']);
                    $refreshed = ($refreshed ?? 0) + 1;
                }
                if ($this->option('refresh-text') && ! $dry && $existing->item) {
                    $this->refreshText($existing->item, $row);
                    $this->line("Updated text #{$row['id']}: {$existing->item->title}");
                }

                continue;
            }

            $sources = array_merge([$row], $members[$row['id']] ?? []);
            // The same pack can sit in two places of the library (e.g. a MINI folder and +Tabletop):
            // an item with the same title in the same top category means it is already on the site.
            if ($this->overlapsImported(array_column($sources, 'path')) || $this->sameTitleExists($row)) {
                $skipped++;

                continue;
            }
            $links = $this->plannedLinks($row, $sources);
            if ($links === []) {
                $this->warn("No files found for #{$row['id']} {$row['path']}");

                continue;
            }

            if ($dry) {
                $this->line(sprintf('#%s  %s › %s  “%s”  [%s]', $row['id'], $row['category'], $row['subcategory'],
                    $row['title'], implode(' | ', array_column($links, 'label'))));
                $created++;

                continue;
            }

            DB::transaction(fn () => $this->createItem($row, $links));
            $this->remember(array_column($sources, 'path'));
            $created++;
            $this->line("Created #{$row['id']}: {$row['title']}");
        }

        $this->info(($dry ? 'Would create' : 'Created')." {$created} draft(s); {$skipped} already imported"
            .(isset($refreshed) ? ", images refreshed on {$refreshed}" : '').'.');

        return self::SUCCESS;
    }

    /** @return list<array<string, string>>|null */
    private function readCsv(string $path): ?array
    {
        if (! is_readable($path)) {
            $this->error("Can't read {$path}");

            return null;
        }
        $fh = fopen($path, 'r');
        $header = fgetcsv($fh, escape: '\\');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $rows = [];
        while (($data = fgetcsv($fh, escape: '\\')) !== false) {
            if (count($data) === count($header)) {
                $rows[] = array_combine($header, $data);
            }
        }
        fclose($fh);

        return $rows;
    }

    /**
     * The download buttons for one pack.
     *
     * @param  list<array<string, string>>  $sources  the pack plus its other versions / parts
     * @return list<array{label: string, path: string, formats: ?string, size: ?string}>
     */
    private function plannedLinks(array $row, array $sources): array
    {
        $links = [];

        if (count($sources) > 1) {
            $merge = str_starts_with($sources[1]['status'], 'merge');
            foreach ($sources as $i => $src) {
                $label = $merge ? 'Part '.($i + 1) : ($src['variant_label'] ?: 'Standard');
                $links[] = ['label' => $label, 'path' => $src['path'], 'formats' => null];
            }
            if (! $merge) {
                // "Standard" next to a supported version is the unsupported one; buttons in name order.
                $labels = array_column($links, 'label');
                if (preg_grep('/supported/i', $labels)) {
                    foreach ($links as &$l) {
                        $l['label'] = $l['label'] === 'Standard' ? 'Unsupported' : $l['label'];
                    }
                    unset($l);
                }
                usort($links, fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));
            }
        } else {
            $formats = array_values(array_filter(explode(' ', $row['formats'])));
            if (count($formats) > 1) {
                // The main button gets everything; single formats are the other options.
                $links[] = ['label' => 'All files', 'path' => $row['path'], 'formats' => null];
                foreach ($formats as $ext) {
                    $links[] = ['label' => (self::FORMAT_NAMES[$ext] ?? strtoupper($ext)).' files', 'path' => $row['path'], 'formats' => $ext];
                }
            } else {
                $links[] = ['label' => 'Download', 'path' => $row['path'], 'formats' => null];
            }
        }

        // Measure what each button really sends; drop buttons that would be empty.
        $out = [];
        foreach ($links as $link) {
            $link['exclude'] = $this->nestedPacks($link['path']);
            $probe = new ItemLink(['type' => ItemLink::TYPE_FOLDER, 'file_path' => $link['path'], 'formats' => $link['formats'],
                'exclude_paths' => $link['exclude']]);
            $files = $probe->folderFiles();
            if ($files === []) {
                continue;
            }
            $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($files)));
            $out[] = $link + ['size' => self::humanSize($bytes), 'bytes' => $bytes, 'count' => count($files)];
        }

        return $out;
    }

    /**
     * Draft, or (with --schedule-per-day) scheduled at the next free release slot: N evenly spaced
     * times inside the daily window, continuing after the latest item already scheduled.
     */
    private function publishState(): array
    {
        $perDay = max(0, (int) $this->option('schedule-per-day'));
        if ($perDay === 0) {
            return ['status' => Item::STATUS_DRAFT];
        }
        [$from, $to] = array_map('intval', explode('-', (string) $this->option('schedule-hours')) + [1 => 21]);
        $tz = (string) $this->option('schedule-tz');
        $gap = max(1, intdiv(max(1, $to - $from) * 60, $perDay));            // minutes between releases

        if ($this->lastSlot === null) {
            $latest = Item::where('status', Item::STATUS_SCHEDULED)->max('published_at');
            $this->lastSlot = \Carbon\CarbonImmutable::parse($latest ?? now())->setTimezone($tz);
            if ($latest === null) {
                $this->lastSlot = $this->lastSlot->subMinutes($gap);             // first one can go right away
            }
        }
        $next = $this->lastSlot->addMinutes($gap);
        $dayStart = $next->setTime($from, 0);
        if ($next->lt($dayStart)) {
            $next = $dayStart;
        } elseif ($next->gt($next->setTime($to, 0))) {
            $next = $next->addDay()->setTime($from, 0);
        }
        if ($next->lt(now($tz))) {
            $next = now($tz)->toImmutable()->addMinute();
        }
        $this->lastSlot = $next;

        return ['status' => Item::STATUS_SCHEDULED, 'published_at' => $next->utc()];
    }

    private function sameTitleExists(array $row): bool
    {
        return Item::withTrashed()->where('title', $row['title'])
            ->whereHas('category', fn ($q) => $q->whereHas('parent', fn ($p) => $p->where('name', $row['category'])))
            ->exists();
    }

    /** True when a path is, contains, or sits inside a path that is already on the site. */
    private function overlapsImported(array $paths): bool
    {
        foreach ($paths as $path) {
            foreach ($this->imported as $done) {
                if ($path === $done || str_starts_with($path, $done.'/') || str_starts_with($done, $path.'/')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function remember(array $paths): void
    {
        $this->imported = array_merge($this->imported, $paths);
        $file = (string) $this->option('imported');
        if ($file !== '' && is_dir(dirname($file)) && is_writable(dirname($file))) {
            file_put_contents($file, implode("\n", $paths)."\n", FILE_APPEND | LOCK_EX);
        }
    }

    /** Packs inside this folder, relative to it, one per line (only the outermost ones). */
    private function nestedPacks(string $path): ?string
    {
        $prefix = rtrim($path, '/').'/';
        $inside = array_values(array_filter($this->allPacks, fn ($p) => str_starts_with($p, $prefix)));
        sort($inside);
        $outer = [];
        foreach ($inside as $p) {
            if (! $outer || ! str_starts_with($p, end($outer).'/')) {
                $outer[] = $p;
            }
        }

        return $outer ? implode("\n", array_map(fn ($p) => substr($p, strlen($prefix)), $outer)) : null;
    }

    /**
     * Re-apply the list's title, category, description and SEO fields to an imported item (e.g.
     * after a correction in overrides.csv). A changed title changes the slug; HasPublicUrl keeps
     * the old address working with a 301.
     */
    private function refreshText(Item $item, array $row): void
    {
        $category = $this->category($row['category'], $row['subcategory']);
        $formats = array_values(array_filter(explode(' ', $row['formats'])));
        $formatNames = array_values(array_unique(array_map(fn ($e) => self::FORMAT_NAMES[$e] ?? strtoupper($e), $formats)));
        $links = $item->links()->orderBy('sort_order')->get()->map(fn ($l) => ['label' => $l->label])->all();
        [$short, $html] = $this->description($row, $formatNames, (string) $item->file_size, $links);

        $title = Str::limit($row['title'], 120, '');
        $item->update([
            'category_id' => $category->id,
            'title' => $title,
            // the address follows a corrected title (HasSlug de-duplicates it; the old one redirects)
            'slug' => $title !== $item->title ? Str::slug($title) : $item->slug,
            'short_description' => Str::limit($short, 300, '…'),
            'description' => $html,
            'file_type' => self::fileType($formatNames),
            'seo_title' => $this->seoTitle($row, $formatNames),
            'seo_description' => $this->seoDescription($row, $formatNames),
        ]);
    }

    private function createItem(array $row, array $links): void
    {
        $category = $this->category($row['category'], $row['subcategory']);
        $formats = array_values(array_filter(explode(' ', $row['formats'])));
        $formatNames = array_values(array_unique(array_map(fn ($e) => self::FORMAT_NAMES[$e] ?? strtoupper($e), $formats)));
        $size = self::humanSize(max(array_column($links, 'bytes')));
        [$short, $html] = $this->description($row, $formatNames, $size, $links);

        $item = Item::create([
            'category_id' => $category->id,
            'title' => Str::limit($row['title'], 120, ''),
            'short_description' => Str::limit($short, 300, '…'),
            'description' => $html,
            'file_size' => $size,
            'file_type' => self::fileType($formatNames),
            ...$this->publishState(),
            'seo_title' => $this->seoTitle($row, $formatNames),
            'seo_description' => $this->seoDescription($row, $formatNames),
        ]);

        foreach ($links as $i => $link) {
            $item->links()->create([
                'label' => $link['label'],
                'type' => ItemLink::TYPE_FOLDER,
                'file_path' => $link['path'],
                'formats' => $link['formats'],
                'exclude_paths' => $link['exclude'],
                'file_size' => $link['size'],
                'sort_order' => $i,
            ]);
        }

        $this->attachImages($item, $row['thumb_key']);

        $tagIds = [];
        foreach ($formatNames as $name) {
            $tagIds[] = Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
        }
        $item->tags()->syncWithoutDetaching($tagIds);
    }

    private function category(string $parentName, string $childName): Category
    {
        $parent = Category::firstOrCreate(
            ['name' => $parentName, 'parent_id' => null],
            ['icon' => self::CATEGORY_ICONS[$parentName] ?? null, 'is_active' => true, 'show_on_home' => true],
        );

        return Category::firstOrCreate(['name' => $childName, 'parent_id' => $parent->id], ['is_active' => true]);
    }

    private function refreshImages(Item $item, string $key): void
    {
        $disk = Storage::disk('public');
        $old = array_filter(array_merge([$item->thumbnail], $item->screenshots()->pluck('path')->all()));
        foreach ($old as $path) {
            Images::forget($path);                                       // resized copies would stay stale
            $disk->delete($path);
        }
        $item->screenshots()->delete();
        $item->forceFill(['thumbnail' => null])->save();
        $this->attachImages($item, $key);
    }

    private function attachImages(Item $item, string $key): void
    {
        $dir = rtrim($this->option('thumbs'), '/').'/'.$key;
        if ($key === '' || ! is_dir($dir)) {
            return;
        }
        $disk = Storage::disk('public');
        // File names carry a content hash: a replaced image gets a new URL, so no browser or
        // Cloudflare cache keeps showing the old one.
        $named = fn (string $file, string $base) => $base.'-'.substr(md5_file($file), 0, 8).'.webp';
        if (is_file("{$dir}/thumb.webp")) {
            $path = 'items/library/'.$named("{$dir}/thumb.webp", $item->slug);
            $disk->put($path, file_get_contents("{$dir}/thumb.webp"));
            $item->forceFill(['thumbnail' => $path])->save(); // save() also clears the cached homepage/sidebar lists
        }
        for ($n = 1; $n <= 4; $n++) {
            if (is_file("{$dir}/shot{$n}.webp")) {
                $path = 'screenshots/library/'.$named("{$dir}/shot{$n}.webp", "{$item->slug}-{$n}");
                $disk->put($path, file_get_contents("{$dir}/shot{$n}.webp"));
                $item->screenshots()->create(['path' => $path, 'sort_order' => $n]);
            }
        }
    }

    /** @return array{0: string, 1: string} short description, HTML description */
    private function description(array $row, array $formats, string $size, array $links): array
    {
        $title = e($row['title']);
        $sub = e($row['subcategory']);
        // Packs that are themselves archives (RAR, 7Z) say so, rather than listing "RAR" as a model format.
        $archives = array_values(array_intersect(array_map('strtoupper', $formats), ['RAR', '7Z']));
        $others = array_values(array_diff($formats, $archives));
        $fmt = $archives
            ? ($others ? implode(', ', $others).', plus files packed in a '.implode(' / ', $archives).' archive' : 'files packed in a '.implode(' / ', $archives).' archive')
            : ($formats ? implode(', ', $formats) : 'the original files');
        $files = (int) $row['files'];
        // Preview pictures travel along in most packs; when no picture type is a listed format,
        // they are not counted as the product ("6 files in STL format", not 7).
        $pictures = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif'];
        if (! array_intersect(array_map('strtolower', $formats), $pictures)) {
            foreach (preg_split('/\s+/', trim((string) ($row['format_counts'] ?? ''))) ?: [] as $tok) {
                [$ext, $n] = array_pad(explode(':', $tok, 2), 2, 0);
                if (in_array(strtolower($ext), $pictures, true) && $files - (int) $n >= 1) {
                    $files -= (int) $n;
                }
            }
        }
        $fileWord = $files === 1 ? 'file' : 'files';

        $kind = $row['kind'] ?? '';
        [$short, $intro, $use] = match (true) {
            $kind === 'laser' => [
                "{$row['title']}: free cut file ({$fmt}) for laser cutters, Cricut and Silhouette.",
                "<strong>{$title}</strong> is a cut file from our {$sub} collection, for laser cutters and cutting machines. It contains {$files} {$fileWord} in {$fmt} format.",
                'Laser: open the SVG, DXF or PDF and set the shapes to cut (DXF units are millimetres). Cricut and Silhouette: upload the SVG (Silhouette Basic Edition: use the DXF) and check the size after upload. Layered designs: cut the bottom layer first and glue the layers in number order. The narrowest parts are about 1 mm at the supplied size, so avoid making them smaller in wood or acrylic, and try a piece of scrap first.',
            ],
            $kind === 'icons' => [
                "{$row['title']}: free icon pack ({$fmt}) for websites, apps, print and presentations.",
                "<strong>{$title}</strong> is a free icon pack from our {$sub} collection, with every icon in {$fmt} format ({$files} {$fileWord} in all).",
                'SVG: open in Figma, Illustrator, Inkscape, Affinity or Canva, or paste straight into a web page. The SVGs use currentColor, so you can recolour them in one click or with CSS. PNG: 512 px with a transparent background, ready for slides, documents and social posts. PDF and EPS: for print work and older design software. The licence text is in LICENSE.txt in the download.',
            ],
            $kind === 'emoji' => [
                "{$row['title']}: free emoji pack ({$fmt}) for websites, apps, stickers, print and presentations.",
                "<strong>{$title}</strong> is a free emoji pack from our {$sub} collection. It contains {$files} {$fileWord} in {$fmt} format.",
                'Use the PNGs (transparent background) in slides, documents, social posts and stickers. Where the pack includes SVG, PDF and EPS, those scale to any size without losing quality, for print and design work. The licence text is in LICENSE.txt in the download.',
            ],
            $kind === 'box' => [
                "{$row['title']}: free laser-cut box plans ({$fmt}) with finger joints, ready for your laser cutter.",
                "<strong>{$title}</strong> is a laser-cut box design from our {$sub} collection. It contains {$files} {$fileWord} in {$fmt} format.",
                'Open the file in your laser software and set the lines to cut. The parts are drawn for the material thickness listed above, so measure your sheet first: joints only fit when the thickness matches. Cut a test piece from scrap to check the fit before cutting the whole box.',
            ],
            default => match ($row['category']) {
            'Tabletop Miniatures' => [
                "{$row['title']}: 3D-printable tabletop miniature files ({$fmt}) from our {$row['subcategory']} collection, ready for your slicer.",
                $archives
                    ? "<strong>{$title}</strong> is a 3D-printable tabletop miniature pack from our {$sub} collection. It comes as {$fmt}, ready to unpack and load into your slicer."
                    : "<strong>{$title}</strong> is a 3D-printable tabletop miniature pack from our {$sub} collection. It contains {$files} {$fileWord} in {$fmt} format, ready to load into your slicer.",
                'Print on a resin or FDM printer. Check the scale for your game system, and add supports in your slicer if the pack does not include a pre-supported version.',
            ],
            'T-Shirt Designs' => [
                "{$row['title']}: print-ready design files ({$fmt}) for t-shirts, mugs, stickers and other print projects.",
                "<strong>{$title}</strong> is a print-ready design pack from our {$sub} collection. It contains {$files} {$fileWord} in {$fmt} format for t-shirts, mugs, stickers, signs and other print projects.",
                'Vector files (SVG, EPS, AI) scale to any size without losing quality and work with cutting machines such as Cricut and Silhouette. PNG files are ready for printing and print-on-demand.',
            ],
            'CNC Models' => $row['subcategory'] === 'Jewelry' ? [
                "{$row['title']}: free 3D jewelry model ({$fmt}) for resin 3D printing, wax casting and jewelry CAD software.",
                "<strong>{$title}</strong> is a 3D jewelry model from our {$sub} collection. It comes as {$fmt} with a JPG preview render.",
                'Open the STL in your slicer or jewelry CAD software and scale it to the size you need; for a ring, check the inner diameter against the ring size you want. Jewelers usually print models like this in castable resin or wax and cast them in metal, and they also print on a standard resin printer. Flat pendants can also be carved as small reliefs on a CNC machine with a fine ball-nose bit.',
            ] : [
                "{$row['title']}: free 3D relief model ({$fmt}) for CNC routers, ready for Aspire, Carveco, ArtCAM and other CAM software.",
                "<strong>{$title}</strong> is a 3D relief model from our {$sub} collection, made for carving on a CNC router or milling machine. It comes as {$fmt} with a JPG preview render.",
                'Import the STL into your CAM software (Vectric Aspire, Carveco, ArtCAM, Fusion 360 and others), set the size and depth for your stock, then run a roughing pass and a finishing pass. A small ball-nose bit brings out the fine detail. The model also works for 3D printing.',
            ],
            default => [
                "{$row['title']}: {$fmt} graphics for design, craft and print projects.",
                "<strong>{$title}</strong> is a graphics pack from our {$sub} collection. It contains {$files} {$fileWord} in {$fmt} format.",
                'Open the files in your design software, or in your cutting machine software for laser and craft projects.',
            ],
            },
        };

        $buttons = count($links) > 1
            ? '<li>Download options: '.e(implode(', ', array_column($links, 'label'))).'</li>'
            : '';

        $html = "<p>{$intro}</p>"
            ."<h2>What's included</h2><ul><li>Formats: ".e($fmt)."</li><li>Files: {$files}</li><li>Download size: ".e($size)."</li>{$buttons}"
            .implode('', array_map(fn ($d) => '<li>'.e(trim($d)).'</li>', array_filter(explode(' | ', (string) ($row['details'] ?? '')), 'strlen')))
            .'</ul>'
            .'<h2>How to use it</h2><p>'.e($use).'</p>'
            .'<p>Downloads come as a zip built for you on the spot.'
            .(count(array_filter(array_column($links, 'label'), fn ($l) => preg_match('/\S files$/i', (string) $l) && strcasecmp((string) $l, 'All files') !== 0)) ? ' Pick a single format to keep the download small.' : '')
            .($archives ? ' Inside the zip, open the '.implode(' / ', $archives).' archive with a free tool such as 7-Zip (Windows) or Keka (Mac).' : '')
            .(preg_match('/(^|\s)\d{3}:/', $row['format_counts'] ?? '') ? ' The archive is split into numbered parts (.001, .002 …): keep them in one folder and open the .001 file.' : '')
            .'</p>'
            .(($row['credit'] ?? '') !== '' ? '<h2>Credits and licence</h2><p>'.e($row['credit']).'</p>' : '');

        return [$short, $html];
    }

    private function seoTitle(array $row, array $formats): string
    {
        $suffix = match (true) {
            ($row['kind'] ?? '') === 'laser' => ' – Free SVG Cut File',
            ($row['kind'] ?? '') === 'box' => ' – Free Laser Cut Box',
            ($row['kind'] ?? '') === 'icons' => ' – Free SVG Icon Pack',
            ($row['kind'] ?? '') === 'emoji' => ' – Free Emoji Pack',
            default => match ($row['category']) {
            'Tabletop Miniatures' => ' – Free STL Miniature',
            'T-Shirt Designs' => ' – T-Shirt Design Files',
            'CNC Models' => $row['subcategory'] === 'Jewelry' ? ' – Free STL Jewelry Model' : ' – Free CNC STL Model',
            default => ' – Free Graphics',
            },
        };
        $title = Str::limit($row['title'], 70 - mb_strlen($suffix), '');

        return Str::limit(trim($title).$suffix, 70, '');
    }

    /** 150–160 characters, no years (house SEO standard). */
    private function seoDescription(array $row, array $formats): string
    {
        $fmt = $formats ? implode(', ', array_slice($formats, 0, 3)) : 'original';
        $title = Str::limit($row['title'], 60, '');
        $text = match (true) {
            ($row['kind'] ?? '') === 'laser' => "Download {$title}, a free cut file in {$fmt} format for laser cutters, Cricut and Silhouette. Ready for wood, acrylic, paper and vinyl.",
            ($row['kind'] ?? '') === 'box' => "Download {$title}, free laser-cut box plans in {$fmt} format with finger joints. Ready for wood or acrylic on your laser cutter.",
            ($row['kind'] ?? '') === 'icons' => "Download {$title}, a free icon pack in {$fmt} format for websites, apps, print and slides. Free for personal and commercial use.",
            ($row['kind'] ?? '') === 'emoji' => "Download {$title}, a free emoji pack in {$fmt} format for websites, apps, stickers and slides. Free for personal and commercial use.",
            default => match ($row['category']) {
            'Tabletop Miniatures' => "Download {$title}, a 3D-printable tabletop miniature in {$fmt} format. Free files for resin and FDM printers, ready for your slicer.",
            'T-Shirt Designs' => "Download {$title}: print-ready {$fmt} design files for t-shirts, mugs, stickers and cutting machines like Cricut and Silhouette.",
            'CNC Models' => $row['subcategory'] === 'Jewelry'
                ? "Download {$title}, a free 3D jewelry model in {$fmt} format for resin 3D printing and wax casting. Scale it to size in your slicer or jewelry CAD software."
                : "Download {$title}, a free 3D relief model in {$fmt} format for CNC routers, ready for Aspire, Carveco and ArtCAM woodcarving.",
            default => "Download {$title}: {$fmt} graphics for design, craft, laser cutting and print projects. Free download, ready to use in your favourite software.",
            },
        };

        return \App\Support\SeoText::fit($text, (string) setting('site_name', 'our site'));
    }

    /** "SVG, EPS, AI …" in the 50-character column, cut only between whole format names. */
    public static function fileType(array $names): string
    {
        $out = '';
        foreach ($names as $name) {
            $next = $out === '' ? $name : $out.', '.$name;
            if (mb_strlen($next) > 50) {
                break;
            }
            $out = $next;
        }

        return $out;
    }

    private static function humanSize(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 1).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
