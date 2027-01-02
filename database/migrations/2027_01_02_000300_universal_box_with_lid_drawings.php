<?php

use App\Jobs\PingIndexNow;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Models\Tag;
use App\Support\Images;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * makerdownloads.com (Jan 2, 2027, Matt's choice): Universal Box with Lid carried Simple Open Box's
 * preview and drawings (an open box, no lid), so it was held as a draft on Dec 31. It now gets its
 * own drawings, made with the open-source Boxes.py UniversalBox generator: 100 x 100 x 100 mm inside,
 * 3 mm material, finger joints, a lid that sits on top with a rounded handle (SVG, DXF, PDF, EPS and a
 * preview picture, in resources/library-fixes/universal-box-with-lid). The files go into a new
 * library folder (the old folder is left untouched), the downloads, text and pictures are replaced,
 * and the item is published. If the library folder can't be written, nothing is changed.
 */
return new class extends Migration
{
    private const SRC = 'resources/library-fixes/universal-box-with-lid';

    private const FOLDER = 'CC0Laser/boxes/universal-box-with-lid-v2';

    private const FORMATS = ['svg' => 'SVG', 'dxf' => 'DXF', 'pdf' => 'PDF', 'eps' => 'EPS'];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        try {
            $this->run();
        } catch (\Throwable $e) {
            Log::error('universal_box_with_lid_drawings failed: '.$e->getMessage());
        }
    }

    private function run(): void
    {
        $item = Item::where('id', 2873)->where('title', 'Universal Box with Lid')->first();
        if (! $item || $item->status !== Item::STATUS_DRAFT) {
            Log::info('universal_box_with_lid_drawings: item not found or not a draft, nothing done');

            return;
        }
        $root = realpath((string) config('downloads.library_root'));
        $dest = $root ? $root.'/'.self::FOLDER : null;
        if ($dest && ! is_dir($dest)) {
            @mkdir($dest, 0775, true);
        }
        if (! $dest || ! is_dir($dest) || ! is_writable($dest)) {
            Log::warning('universal_box_with_lid_drawings: library folder not writable, nothing done', ['dest' => $dest]);

            return;
        }
        foreach (File::files(base_path(self::SRC.'/files')) as $file) {
            if (! @copy($file->getPathname(), $dest.'/'.$file->getFilename())) {
                Log::warning('universal_box_with_lid_drawings: copy failed, nothing done', ['file' => $file->getFilename()]);

                return;
            }
        }

        // Downloads: every file, then one button per format (as the import makes them).
        ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_FOLDER)->delete();
        $plan = [['All files', null]];
        foreach (self::FORMATS as $ext => $name) {
            $plan[] = ["{$name} files", $ext];
        }
        $total = 0;
        foreach ($plan as $i => [$label, $ext]) {
            $link = new ItemLink(['item_id' => $item->id, 'label' => $label, 'type' => ItemLink::TYPE_FOLDER,
                'file_path' => self::FOLDER, 'formats' => $ext, 'sort_order' => $i]);
            $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($link->folderFiles())));
            $total = max($total, $bytes);
            $link->file_size = $this->human($bytes);
            $link->save();
        }

        $fmt = implode(', ', self::FORMATS);
        $size = $this->human($total);
        $sub = e((string) Category::find($item->category_id)?->name ?: 'Laser Cut Boxes');
        $details = ['Material thickness: 3 mm', 'Sheet size: 222 x 471 mm', 'Inside size: 100 x 100 x 100 mm',
            'Lid: sits on top of the box, with a rounded handle'];
        $html = "<p><strong>Universal Box with Lid</strong> is a laser-cut box design from our {$sub} collection. It contains 4 files in {$fmt} format.</p>"
            ."<h2>What's included</h2><ul><li>Formats: {$fmt}</li><li>Files: 4</li><li>Download size: {$size}</li>"
            .'<li>Download options: '.e(implode(', ', array_column($plan, 0))).'</li>'
            .implode('', array_map(fn ($d) => '<li>'.e($d).'</li>', $details)).'</ul>'
            .'<h2>How to use it</h2><p>Open the file in your laser software and set the lines to cut. The parts are drawn for the material thickness listed above, so measure your sheet first: joints only fit when the thickness matches. Cut a test piece from scrap to check the fit before cutting the whole box.</p>'
            .'<p>Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.</p>'
            .'<h2>Credits and licence</h2><p>Designed with the open-source Boxes.py generator (UniversalBox).</p>';

        // Pictures.
        $disk = Storage::disk('public');
        $img = base_path(self::SRC.'/images');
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
            fn ($name) => Tag::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], ['name' => $name])->id,
            array_values(self::FORMATS)
        ));

        \Illuminate\Support\Facades\DB::table('redirects')->where('from_path', '/download/'.$item->slug)->delete();

        $cat = Category::find($item->category_id);
        Category::whereIn('id', array_filter([$cat?->id, $cat?->parent_id]))->get()->each->refreshItemsCount();
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
        PingIndexNow::dispatch([url('/download/'.$item->slug)]);
        Log::info('universal_box_with_lid_drawings: published with its own drawings', ['folder' => self::FOLDER, 'size' => $size]);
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
};
