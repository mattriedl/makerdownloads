<?php

use App\Jobs\PingIndexNow;
use App\Jobs\ScanHostedFile;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Models\Tag;
use App\Support\Images;
use App\Support\SiteData;
use App\Support\StlRender;
use App\Support\VirusScanner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * makerdownloads.com (Jan 2, 2027, Matt's choice): 000200 and 000300 left Chaos Warrior and
 * Universal Box with Lid as drafts on the live site (most likely the updating user can't write the
 * download library, and the Python renderer can't run there). Same fixes, with ways that need
 * neither:
 *  - Chaos Warrior: pictures rendered from its own STL models, by the Python renderer when it
 *    runs, otherwise in PHP (App\Support\StlRender); the other pack's photo is left out of its
 *    download; published again.
 *  - Universal Box with Lid: its own Boxes.py drawings, in a new library folder when the library
 *    can be written, otherwise as files the site hosts itself (a zip of everything plus one file
 *    per format); new text and pictures; published.
 * Each item is only touched while it is still a draft; if a step fails it stays a draft.
 */
return new class extends Migration
{
    private const SRC = 'resources/library-fixes/universal-box-with-lid';

    private const FOLDER = 'CC0Laser/boxes/universal-box-with-lid-v2';

    private const FORMATS = ['svg' => 'SVG', 'dxf' => 'DXF', 'pdf' => 'PDF', 'eps' => 'EPS'];

    public array $log = [];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        foreach (['chaosWarrior', 'universalBox'] as $step) {
            try {
                $this->log[$step] = $this->{$step}();
            } catch (\Throwable $e) {
                $this->log[$step] = 'failed: '.$e->getMessage();
            }
        }
        Log::info('retry_held_items', $this->log);
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
    }

    // ---- Chaos Warrior -------------------------------------------------------------------------

    private function chaosWarrior(): string
    {
        $item = Item::where('id', 150)->where('title', 'Chaos Warrior')->first();
        if (! $item || $item->status !== Item::STATUS_DRAFT) {
            return 'not a draft, left alone';
        }
        $links = ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_FOLDER)->orderBy('sort_order')->get();
        $folder = $links->map->libraryPath()->filter(fn ($p) => $p && is_dir($p))->first();
        if (! $folder) {
            return 'no library folder';
        }

        $shots = $this->renderWithPython($folder) ?: $this->renderWithPhp($folder);
        if (! $shots) {
            return 'no model rendered';
        }

        // The other pack's photo: any picture in the folder that looks like the old thumbnail.
        $disk = Storage::disk('public');
        $ref = $this->hash($disk->exists((string) $item->thumbnail) ? $disk->get($item->thumbnail) : null);
        $wrong = [];
        if ($ref !== null) {
            foreach ($links->first()->folderFiles() as $abs => $rel) {
                if (preg_match('/\.(jpe?g|png|webp|jfif)$/i', $rel) && ($h = $this->hash((string) @file_get_contents($abs))) !== null
                    && $this->distance($h, $ref) <= 10) {
                    $wrong[] = $rel;
                }
            }
        }
        $sizes = [];
        foreach ($links as $link) {
            if ($wrong !== []) {
                $link->exclude_paths = implode("\n", array_unique(array_merge($link->excludeList(), $wrong)));
            }
            $sizes[] = $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($link->folderFiles())));
            $link->file_size = $this->human($bytes);
            $link->save();
        }

        foreach ($item->screenshots()->pluck('path') as $old) {
            Images::forget($old);
        }
        $item->screenshots()->delete();
        $oldThumb = $item->thumbnail;
        $name = fn (string $data, string $base) => $base.'-'.substr(md5($data), 0, 8).'.webp';
        $thumb = 'items/library/'.$name($shots['thumb'], $item->slug);
        $disk->put($thumb, $shots['thumb']);
        foreach ($shots['shots'] as $n => $data) {
            $path = 'screenshots/library/'.$name($data, $item->slug.'-'.($n + 1));
            $disk->put($path, $data);
            $item->screenshots()->create(['path' => $path, 'sort_order' => $n + 1]);
        }
        Images::forget($oldThumb);

        $item->forceFill(['thumbnail' => $thumb, 'file_size' => $this->human(max($sizes ?: [0])), 'status' => Item::STATUS_PUBLISHED])->save();
        DB::table('redirects')->where('from_path', '/download/'.$item->slug)->delete();
        $this->recount($item);
        PingIndexNow::dispatch([url('/download/'.$item->slug)]);

        return 'published ('.$shots['by'].' render, '.count($shots['shots']).' pictures, left out: '.implode(', ', $wrong).')';
    }

    /** @return array{thumb: string, shots: list<string>, by: string}|null */
    private function renderWithPython(string $folder): ?array
    {
        $tmp = storage_path('app/private/render-chaos-warrior');
        File::deleteDirectory($tmp);
        File::ensureDirectoryExists($tmp);
        try {
            $result = Process::timeout(900)->run(['python3', base_path('tools/library/render_item.py'), $folder, $tmp]);
            if (! $result->successful() || ! is_file("{$tmp}/thumb.webp")) {
                return null;
            }
            $shots = [];
            for ($n = 1; $n <= 4; $n++) {
                if (is_file("{$tmp}/shot{$n}.webp")) {
                    $shots[] = (string) file_get_contents("{$tmp}/shot{$n}.webp");
                }
            }

            return ['thumb' => (string) file_get_contents("{$tmp}/thumb.webp"), 'shots' => $shots, 'by' => 'python'];
        } catch (\Throwable) {
            return null;
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    /** @return array{thumb: string, shots: list<string>, by: string}|null */
    private function renderWithPhp(string $folder): ?array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
        $models = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            /** @var \SplFileInfo $f */
            if ($f->isFile() && strtolower($f->getExtension()) === 'stl' && ! str_starts_with($f->getFilename(), '._')
                && ! str_contains($f->getPathname(), '__MACOSX') && $f->getSize() <= StlRender::MAX_BYTES) {
                $models[] = $f->getPathname();
            }
        }
        // Clean (unsupported) versions first, then the largest models, as the Python renderer does.
        $supported = fn ($p) => (bool) preg_match('/(?<!un)(?<!un_)(?<!un-)support/i', $p);
        usort($models, fn ($a, $b) => [$supported($a), -filesize($a)] <=> [$supported($b), -filesize($b)]);
        $started = microtime(true);
        $images = [];
        foreach ($models as $path) {
            if (count($images) === 4 || (count($images) > 0 && microtime(true) - $started > 300)) {
                break;
            }
            if ($im = StlRender::render($path)) {
                $images[] = $im;
            }
        }
        if (! $images) {
            return null;
        }

        return ['thumb' => StlRender::webp($images[0], 600), 'shots' => array_map(fn ($im) => StlRender::webp($im, 1000), $images), 'by' => 'php'];
    }

    // ---- Universal Box with Lid ----------------------------------------------------------------

    private function universalBox(): string
    {
        $item = Item::where('id', 2873)->where('title', 'Universal Box with Lid')->first();
        if (! $item || $item->status !== Item::STATUS_DRAFT) {
            return 'not a draft, left alone';
        }
        $src = base_path(self::SRC);
        $plan = ['All files' => null];
        foreach (self::FORMATS as $ext => $name) {
            $plan["{$name} files"] = $ext;
        }

        $links = $this->libraryLinks($item, $src, $plan) ?? $this->hostedLinks($item, $src, $plan);
        if ($links === null) {
            return 'files could not be stored';
        }
        [$mode, $total] = $links;

        $fmt = implode(', ', self::FORMATS);
        $size = $this->human($total);
        $sub = e((string) Category::find($item->category_id)?->name ?: 'Laser Cut Boxes');
        $details = ['Material thickness: 3 mm', 'Sheet size: 222 x 471 mm', 'Inside size: 100 x 100 x 100 mm',
            'Lid: sits on top of the box, with a rounded handle'];
        $delivery = $mode === 'library'
            ? 'Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.'
            : 'The complete pack downloads as one .zip file; each single-format option downloads just that file.';
        $html = "<p><strong>Universal Box with Lid</strong> is a laser-cut box design from our {$sub} collection. It contains 4 files in {$fmt} format.</p>"
            ."<h2>What's included</h2><ul><li>Formats: {$fmt}</li><li>Files: 4</li><li>Download size: {$size}</li>"
            .'<li>Download options: '.e(implode(', ', array_keys($plan))).'</li>'
            .implode('', array_map(fn ($d) => '<li>'.e($d).'</li>', $details)).'</ul>'
            .'<h2>How to use it</h2><p>Open the file in your laser software and set the lines to cut. The parts are drawn for the material thickness listed above, so measure your sheet first: joints only fit when the thickness matches. Cut a test piece from scrap to check the fit before cutting the whole box.</p>'
            ."<p>{$delivery}</p>"
            .'<h2>Credits and licence</h2><p>Designed with the open-source Boxes.py generator (UniversalBox).</p>';

        $disk = Storage::disk('public');
        $img = "{$src}/images";
        $named = fn (string $file, string $base) => $base.'-'.substr(md5_file($file), 0, 8).'.webp';
        foreach ($item->screenshots()->pluck('path') as $old) {
            Images::forget($old);
        }
        $item->screenshots()->delete();
        $oldThumb = $item->thumbnail;
        $thumb = 'items/library/'.$named("{$img}/thumb.webp", $item->slug);
        $disk->put($thumb, file_get_contents("{$img}/thumb.webp"));
        $shot = 'screenshots/library/'.$named("{$img}/shot1.webp", "{$item->slug}-1");
        $disk->put($shot, file_get_contents("{$img}/shot1.webp"));
        $item->screenshots()->create(['path' => $shot, 'sort_order' => 1]);
        Images::forget($oldThumb);

        $item->forceFill([
            'short_description' => "Universal Box with Lid: free laser-cut box plans ({$fmt}) with finger joints and a lift-off lid, ready for your laser cutter.",
            'description' => $html,
            'file_size' => $size,
            'file_type' => $fmt,
            'thumbnail' => $thumb,
            'seo_title' => 'Universal Box with Lid – Free Laser Cut Box',
            'seo_description' => 'Download Universal Box with Lid, free laser-cut box plans in SVG, DXF, PDF and EPS with finger joints and a lift-off lid. Ready for wood or acrylic sheets.',
            'status' => Item::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->save();
        $item->tags()->syncWithoutDetaching(array_map(
            fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id,
            array_values(self::FORMATS)
        ));
        DB::table('redirects')->where('from_path', '/download/'.$item->slug)->delete();
        $this->recount($item);
        PingIndexNow::dispatch([url('/download/'.$item->slug)]);

        return "published ({$mode} files, {$size})";
    }

    /** Files in a new library folder, zipped on the fly. @return array{0: string, 1: int}|null */
    private function libraryLinks(Item $item, string $src, array $plan): ?array
    {
        $root = realpath((string) config('downloads.library_root'));
        $dest = $root ? $root.'/'.self::FOLDER : null;
        if ($dest && ! is_dir($dest)) {
            @mkdir($dest, 0775, true);
        }
        if (! $dest || ! is_dir($dest) || ! is_writable($dest)) {
            return null;
        }
        foreach (File::files("{$src}/files") as $file) {
            if (! @copy($file->getPathname(), $dest.'/'.$file->getFilename())) {
                return null;
            }
        }
        ItemLink::where('item_id', $item->id)->whereIn('type', [ItemLink::TYPE_FOLDER, ItemLink::TYPE_HOSTED])->delete();
        $total = 0;
        $i = 0;
        foreach ($plan as $label => $ext) {
            $link = new ItemLink(['item_id' => $item->id, 'label' => $label, 'type' => ItemLink::TYPE_FOLDER,
                'file_path' => self::FOLDER, 'formats' => $ext, 'sort_order' => $i++]);
            $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($link->folderFiles())));
            $total = max($total, $bytes);
            $link->file_size = $this->human($bytes);
            $link->save();
        }

        return ['library', $total];
    }

    /** Files the site hosts itself: a zip of everything, and one file per format. @return array{0: string, 1: int}|null */
    private function hostedLinks(Item $item, string $src, array $plan): ?array
    {
        $disk = Storage::disk('local');
        $dir = 'library-fixes/universal-box-with-lid';
        $files = ['All files' => "{$src}/universal-box-with-lid.zip"];
        foreach (self::FORMATS as $ext => $name) {
            $files["{$name} files"] = "{$src}/files/universal-box-with-lid.{$ext}";
        }
        foreach ($files as $path) {
            if (! is_file($path) || ! $disk->put($dir.'/'.basename($path), (string) file_get_contents($path))) {
                return null;
            }
        }
        ItemLink::where('item_id', $item->id)->whereIn('type', [ItemLink::TYPE_FOLDER, ItemLink::TYPE_HOSTED])->delete();
        $total = 0;
        $i = 0;
        foreach ($plan as $label => $ext) {
            $bytes = (int) filesize($files[$label]);
            $total = max($total, $bytes);
            $link = ItemLink::create(['item_id' => $item->id, 'label' => $label, 'type' => ItemLink::TYPE_HOSTED,
                'file_path' => $dir.'/'.basename($files[$label]), 'file_size' => $this->human($bytes), 'sort_order' => $i++]);
            // Scan now, so the download works at once even before the queue runs.
            (new ScanHostedFile($link->id))->handle(app(VirusScanner::class));
        }

        return ['hosted', $total];
    }

    // ---- shared --------------------------------------------------------------------------------

    private function recount(Item $item): void
    {
        $cat = Category::find($item->category_id);
        Category::whereIn('id', array_filter([$cat?->id, $cat?->parent_id]))->get()->each->refreshItemsCount();
    }

    private function human(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 1).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    /** 64-bit difference hash as a bit string. */
    private function hash(?string $data): ?string
    {
        if (blank($data) || ! ($src = @imagecreatefromstring($data))) {
            return null;
        }
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $src, 0, 0, 0, 0, 9, 8, imagesx($src), imagesy($src));
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $a = imagecolorat($small, $x, $y);
                $b = imagecolorat($small, $x + 1, $y);
                $la = (($a >> 16) & 255) + (($a >> 8) & 255) + ($a & 255);
                $lb = (($b >> 16) & 255) + (($b >> 8) & 255) + ($b & 255);
                $bits .= $la > $lb ? '1' : '0';
            }
        }

        return $bits;
    }

    private function distance(string $a, string $b): int
    {
        return count(array_diff_assoc(str_split($a), str_split($b)));
    }
};
