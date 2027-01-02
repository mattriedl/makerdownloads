<?php

use App\Jobs\PingIndexNow;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Support\Images;
use App\Support\SiteData;
use App\Support\StlRender;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * makerdownloads.com (Jan 2, 2027, Matt's choice), after 000400:
 *  - Universal Box with Lid (now live, hosted files): the single-format options say so, and the
 *    listed download size is the complete pack's (the zip), not the largest single file.
 *  - Chaos Warrior: its models are inside a RAR archive, so nothing could render them. Unpack the
 *    STL files to a temporary folder (7-Zip or unrar), render them in PHP, leave the other pack's
 *    photo out of the download (the download is then the RAR itself, so the text says so), and
 *    publish it again. If the archive can't be unpacked or nothing renders, it stays a draft.
 */
return new class extends Migration
{
    public array $log = [];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        foreach (['universalBox', 'chaosWarrior'] as $step) {
            try {
                $this->log[$step] = $this->{$step}();
            } catch (\Throwable $e) {
                $this->log[$step] = 'failed: '.$e->getMessage();
            }
        }
        Log::info('finish_held_items', $this->log);
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
    }

    private function universalBox(): string
    {
        $item = Item::where('id', 2873)->where('title', 'Universal Box with Lid')->first();
        if (! $item) {
            return 'not found';
        }
        $links = ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_HOSTED)->orderBy('sort_order')->get();
        if ($links->isEmpty()) {
            return 'no hosted files, left alone';
        }
        $zip = null;
        foreach ($links as $link) {
            $ext = strtolower(pathinfo((string) $link->file_path, PATHINFO_EXTENSION));
            if ($ext === 'zip') {
                $zip = $link;
            } elseif (in_array($ext, ['svg', 'dxf', 'pdf', 'eps'], true) && $link->formats !== $ext) {
                $link->formats = $ext;
                $link->save();
            }
        }
        if ($zip && $zip->file_size) {
            $html = preg_replace('#<li>Download size: [^<]*</li>#', '<li>Download size: '.e($zip->file_size).'</li>', (string) $item->description, 1);
            $item->forceFill(['file_size' => $zip->file_size, 'description' => $html])->save();
        }

        return 'options and size updated';
    }

    private function chaosWarrior(): string
    {
        $item = Item::where('id', 150)->where('title', 'Chaos Warrior')->first();
        if (! $item || $item->status !== Item::STATUS_DRAFT) {
            return 'not a draft, left alone';
        }
        $links = ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_FOLDER)->orderBy('sort_order')->get();
        if ($links->isEmpty()) {
            return 'no library folder';
        }
        $files = $links->first()->folderFiles();
        $archive = collect(array_keys($files))->first(fn ($p) => preg_match('/\.(rar|7z|zip)$/i', $p));
        if (! $archive) {
            return 'no archive in the folder';
        }

        $tmp = storage_path('app/private/render-chaos-warrior');
        File::deleteDirectory($tmp);
        File::ensureDirectoryExists($tmp);
        try {
            $models = $this->unpackModels($archive, $tmp);
            if (! $models) {
                return 'no STL could be unpacked';
            }
            @set_time_limit(0);
            @ini_set('memory_limit', '1024M');
            $supported = fn ($p) => (bool) preg_match('/(?<!un)(?<!un_)(?<!un-)support/i', basename($p));
            usort($models, fn ($a, $b) => [$supported($a), -filesize($a)] <=> [$supported($b), -filesize($b)]);
            $images = [];
            $started = microtime(true);
            foreach ($models as $path) {
                if (count($images) === 4 || ($images && microtime(true) - $started > 300)) {
                    break;
                }
                if ($im = StlRender::render($path)) {
                    $images[] = $im;
                }
            }
            $unpacked = array_map('basename', $models);
        } finally {
            File::deleteDirectory($tmp);
        }
        if (! $images) {
            return 'no model rendered';
        }

        // Leave the other pack's photo (every picture next to the archive) out of the download.
        $wrong = array_values(array_filter($files, fn ($rel) => preg_match('/\.(jpe?g|png|webp|jfif)$/i', $rel)));
        foreach ($links as $link) {
            if ($wrong) {
                $link->exclude_paths = implode("\n", array_unique(array_merge($link->excludeList(), $wrong)));
            }
            $link->file_size = $this->human((float) array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($link->folderFiles()))));
            $link->save();
        }

        $disk = Storage::disk('public');
        foreach ($item->screenshots()->pluck('path') as $old) {
            Images::forget($old);
        }
        $item->screenshots()->delete();
        $oldThumb = $item->thumbnail;
        $named = fn (string $data, string $base) => $base.'-'.substr(md5($data), 0, 8).'.webp';
        $thumbData = StlRender::webp($images[0], 600);
        $thumb = 'items/library/'.$named($thumbData, $item->slug);
        $disk->put($thumb, $thumbData);
        foreach ($images as $n => $im) {
            $data = StlRender::webp($im, 1000);
            $path = 'screenshots/library/'.$named($data, $item->slug.'-'.($n + 1));
            $disk->put($path, $data);
            $item->screenshots()->create(['path' => $path, 'sort_order' => $n + 1]);
        }
        Images::forget($oldThumb);

        // The download is now the RAR archive itself, not a zip with a picture.
        $html = (string) $item->description;
        $html = preg_replace('#<li>Files: \d+</li>#', '<li>Files: 1</li>', $html, 1);
        $html = preg_replace(
            '#<p>Downloads come as a zip built for you on the spot\.[^<]*</p>#',
            '<p>The download is the RAR archive itself: open it with a free tool such as 7-Zip (Windows) or Keka (Mac), then load the STL files into your slicer.</p>',
            $html, 1);
        $item->forceFill([
            'thumbnail' => $thumb,
            'description' => $html,
            'file_size' => $links->first()->file_size,
            'status' => Item::STATUS_PUBLISHED,
        ])->save();
        DB::table('redirects')->where('from_path', '/download/'.$item->slug)->delete();
        $cat = Category::find($item->category_id);
        Category::whereIn('id', array_filter([$cat?->id, $cat?->parent_id]))->get()->each->refreshItemsCount();
        PingIndexNow::dispatch([url('/download/'.$item->slug)]);

        return 'published ('.count($images).' pictures from '.implode(', ', array_slice($unpacked, 0, 4)).'; left out: '.implode(', ', $wrong).')';
    }

    /** STL files from the archive, unpacked flat into $tmp. @return list<string> */
    private function unpackModels(string $archive, string $tmp): array
    {
        $commands = [
            ['7z', 'e', '-y', '-p', '-o'.$tmp, $archive, '*.stl', '*.STL', '-r'],
            ['7za', 'e', '-y', '-p', '-o'.$tmp, $archive, '*.stl', '*.STL', '-r'],
            ['unrar', 'e', '-o+', '-p-', '-y', $archive, '*.stl', $tmp.'/'],
        ];
        foreach ($commands as $cmd) {
            try {
                Process::timeout(600)->run($cmd);
            } catch (\Throwable) {
                continue;
            }
            $found = array_values(array_filter(glob($tmp.'/*') ?: [], fn ($p) => is_file($p) && preg_match('/\.stl$/i', $p) && filesize($p) > 84));
            if ($found) {
                return $found;
            }
        }

        return [];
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
};
