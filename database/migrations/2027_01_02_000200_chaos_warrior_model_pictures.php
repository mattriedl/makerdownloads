<?php

use App\Jobs\PingIndexNow;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Support\Images;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * makerdownloads.com (Jan 2, 2027, Matt's choice): Chaos Warrior's only photo is the Modular Town
 * Ruins picture, so it was hidden on Dec 31. Give it pictures rendered from its own STL models
 * (tools/library/render_item.py), leave the other pack's photo out of its download, and publish it
 * again. If nothing renders, the item stays a draft and the log says why; nothing is changed.
 */
return new class extends Migration
{
    public array $log = [];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        try {
            $this->run();
        } catch (\Throwable $e) {
            Log::error('chaos_warrior_model_pictures failed: '.$e->getMessage(), $this->log);
        }
    }

    private function run(): void
    {
        $item = Item::where('id', 150)->where('title', 'Chaos Warrior')->first();
        if (! $item || $item->status !== Item::STATUS_DRAFT) {
            Log::info('chaos_warrior_model_pictures: item not found or not a draft, nothing done');

            return;
        }
        $links = ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_FOLDER)->orderBy('sort_order')->get();
        $folder = $links->map->libraryPath()->filter(fn ($p) => $p && is_dir($p))->first();
        if (! $folder) {
            Log::warning('chaos_warrior_model_pictures: no library folder, nothing done');

            return;
        }

        $tmp = storage_path('app/private/render-chaos-warrior');
        File::deleteDirectory($tmp);
        File::ensureDirectoryExists($tmp);
        $result = Process::timeout(900)->run(['python3', base_path('tools/library/render_item.py'), $folder, $tmp]);
        $this->log['render'] = trim($result->output()."\n".$result->errorOutput());
        if (! $result->successful() || ! is_file("{$tmp}/thumb.webp")) {
            Log::warning('chaos_warrior_model_pictures: no render, item left as a draft', $this->log);
            File::deleteDirectory($tmp);

            return;
        }

        // The other pack's photo: any picture in the folder that looks like the old thumbnail.
        $ref = $this->hash(Storage::disk('public')->exists((string) $item->thumbnail) ? Storage::disk('public')->get($item->thumbnail) : null);
        $wrong = [];
        if ($ref !== null) {
            foreach ($links->first()->folderFiles() as $abs => $rel) {
                if (preg_match('/\.(jpe?g|png|webp|jfif)$/i', $rel) && ($h = $this->hash((string) @file_get_contents($abs))) !== null
                    && $this->distance($h, $ref) <= 10) {
                    $wrong[] = $rel;
                }
            }
        }
        $this->log['excluded_from_download'] = $wrong;
        foreach ($links as $link) {
            if ($wrong !== []) {
                $link->exclude_paths = implode("\n", array_unique(array_merge($link->excludeList(), $wrong)));
            }
            $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($link->folderFiles())));
            $link->file_size = $this->human($bytes);
            $link->save();
        }

        // New pictures (content-hashed names, like the library import).
        $disk = Storage::disk('public');
        $named = fn (string $file, string $base) => $base.'-'.substr(md5_file($file), 0, 8).'.webp';
        foreach ($item->screenshots()->pluck('path') as $old) {
            Images::forget($old);
        }
        $item->screenshots()->delete();
        $oldThumb = $item->thumbnail;
        $thumb = 'items/library/'.$named("{$tmp}/thumb.webp", $item->slug);
        $disk->put($thumb, file_get_contents("{$tmp}/thumb.webp"));
        for ($n = 1; $n <= 4; $n++) {
            if (is_file("{$tmp}/shot{$n}.webp")) {
                $path = 'screenshots/library/'.$named("{$tmp}/shot{$n}.webp", "{$item->slug}-{$n}");
                $disk->put($path, file_get_contents("{$tmp}/shot{$n}.webp"));
                $item->screenshots()->create(['path' => $path, 'sort_order' => $n]);
            }
        }
        Images::forget($oldThumb);
        File::deleteDirectory($tmp);

        $item->forceFill([
            'thumbnail' => $thumb,
            'file_size' => $this->human(max(array_map(fn ($l) => array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($l->folderFiles()))), $links->all()))),
            'status' => Item::STATUS_PUBLISHED,
        ])->save();
        DB::table('redirects')->where('from_path', '/download/'.$item->slug)->delete();

        $cat = Category::find($item->category_id);
        Category::whereIn('id', array_filter([$cat?->id, $cat?->parent_id]))->get()->each->refreshItemsCount();
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
        PingIndexNow::dispatch([url('/download/'.$item->slug)]);
        Log::info('chaos_warrior_model_pictures: published with rendered pictures', $this->log);
    }

    public function down(): void
    {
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
