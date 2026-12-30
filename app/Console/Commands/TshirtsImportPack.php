<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Models\Tag;
use App\Support\SeoText;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * makerdownloads.com: import a t-shirt design pack built by tools/tshirts/build_pack.py.
 *
 * The manifest (content/tshirts/pack-N.json) holds each design's title, subcategory, text, print
 * details and credit. The built folder holds designs/<slug>.zip (PNG, SVG, README) and
 * images/<slug>/{thumb,shot1,shot2}.webp. Each design becomes one item under T-Shirt Designs with
 * the zip as a file hosted on this site. Designs marked publish_now go live at once; the rest are
 * scheduled and handed to content:mix-schedule so they join the daily releases. Safe to run again:
 * a design whose slug already exists is skipped.
 */
class TshirtsImportPack extends Command
{
    protected $signature = 'tshirts:import-pack
        {--manifest=content/tshirts/pack-1.json : Pack manifest, relative to the app folder}
        {--src= : Folder the build script wrote (designs/ and images/)}
        {--per-day= : Daily releases for the mixed schedule (default: the current rate)}
        {--dry-run : List what would be imported}';

    protected $description = 'Import a t-shirt design pack: items, hosted zips, images; schedule the rest';

    public function handle(): int
    {
        $manifest = json_decode((string) @file_get_contents(base_path($this->option('manifest'))), true);
        $src = rtrim((string) $this->option('src'), '/');
        if (! is_array($manifest) || empty($manifest['items'])) {
            $this->error('Manifest not found or empty.');

            return self::FAILURE;
        }
        if (! $this->option('dry-run') && ! is_dir("{$src}/designs")) {
            $this->error("No designs/ folder in {$src}.");

            return self::FAILURE;
        }

        $parent = Category::whereNull('parent_id')->where('name', 'T-Shirt Designs')->first();
        if (! $parent) {
            $this->error('Category "T-Shirt Designs" not found.');

            return self::FAILURE;
        }

        $made = ['now' => 0, 'scheduled' => 0, 'skipped' => 0];
        foreach ($manifest['items'] as $d) {
            if (Item::withTrashed()->where('slug', $d['slug'])->exists()) {
                $made['skipped']++;

                continue;
            }
            $zip = "{$src}/designs/{$d['slug']}.zip";
            if ($this->option('dry-run')) {
                $this->line(($d['publish_now'] ? 'now   ' : 'later ')."{$d['subcategory']}: {$d['title']}");
                $made[$d['publish_now'] ? 'now' : 'scheduled']++;

                continue;
            }
            if (! is_file($zip)) {
                $this->warn("Missing {$zip}, skipped.");
                $made['skipped']++;

                continue;
            }
            $this->importOne($d, $parent, $zip, "{$src}/images/{$d['slug']}");
            $made[$d['publish_now'] ? 'now' : 'scheduled']++;
            $this->line(($d['publish_now'] ? 'published ' : 'scheduled ').$d['title']);
        }

        $this->info("Published {$made['now']}, scheduled {$made['scheduled']}, skipped {$made['skipped']}.");

        if ($made['scheduled'] && ! $this->option('dry-run')) {
            $perDay = (int) ($this->option('per-day') ?: $this->currentRate());
            $this->info("Mixing the schedule: {$perDay} a day, shared equally between categories.");
            $this->call('content:mix-schedule', ['--per-day' => $perDay, '--equal' => true]);
        }

        return self::SUCCESS;
    }

    private function importOne(array $d, Category $parent, string $zip, string $images): void
    {
        $category = Category::firstOrCreate(['name' => $d['subcategory'], 'parent_id' => $parent->id], ['is_active' => true]);
        $formats = $d['has_svg'] ? ['PNG', 'SVG'] : ['PNG'];
        $size = self::humanSize((int) filesize($zip));

        $path = Storage::disk('local')->putFileAs('downloads/tshirts', new File($zip), "{$d['slug']}.zip");

        $item = Item::create([
            'category_id' => $category->id,
            'title' => $d['title'],
            'slug' => $d['slug'],
            'short_description' => Str::limit($this->short($d), 300, '…'),
            'description' => $this->html($d, $size),
            'file_size' => $size,
            'file_type' => implode(', ', $formats),
            'license' => 'CC0 1.0 (public domain)',
            'publisher' => Str::limit($d['artist'], 120, ''),
            'publisher_url' => $d['source_url'],
            'status' => $d['publish_now'] ? Item::STATUS_PUBLISHED : Item::STATUS_SCHEDULED,
            'published_at' => $d['publish_now'] ? now() : now()->addDays(60),   // re-timed by content:mix-schedule
            'seo_title' => $this->seoTitle($d),
            'seo_description' => $this->seoDescription($d),
        ]);

        $item->links()->create([
            'label' => 'Download',
            'type' => ItemLink::TYPE_HOSTED,
            'file_path' => $path,
            'file_size' => $size,
            'sort_order' => 0,
        ]);

        $disk = Storage::disk('public');
        $named = fn (string $file, string $base) => $base.'-'.substr(md5_file($file), 0, 8).'.webp';
        if (is_file("{$images}/thumb.webp")) {
            $p = 'items/library/'.$named("{$images}/thumb.webp", $item->slug);
            $disk->put($p, file_get_contents("{$images}/thumb.webp"));
            $item->forceFill(['thumbnail' => $p])->save();
        }
        $captions = [
            1 => "Mockup on a {$d['shirt']} t-shirt",
            2 => "The artwork: about {$d['width_in']} × {$d['height_in']} inches at full print size",
        ];
        foreach ($captions as $n => $caption) {
            if (is_file("{$images}/shot{$n}.webp")) {
                $p = 'screenshots/library/'.$named("{$images}/shot{$n}.webp", "{$item->slug}-{$n}");
                $disk->put($p, file_get_contents("{$images}/shot{$n}.webp"));
                $item->screenshots()->create(['path' => $p, 'sort_order' => $n, 'caption' => $caption]);
            }
        }

        $item->tags()->syncWithoutDetaching(array_map(
            fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id,
            $formats,
        ));
    }

    /** Daily releases now in the queue (scheduled over the next week), or 25 when nothing is queued. */
    private function currentRate(): int
    {
        $week = Item::where('status', Item::STATUS_SCHEDULED)
            ->whereBetween('published_at', [now(), now()->addDays(7)])->count();

        return $week ? max(5, (int) ceil($week / 7)) : 25;
    }

    private function files(array $d): string
    {
        return $d['has_svg'] ? 'PNG and SVG' : 'PNG';
    }

    private function short(array $d): string
    {
        return "{$d['title']}: a free, print-ready {$this->files($d)} t-shirt design. ".self::firstSentence($d['intro']);
    }

    private function html(array $d, string $size): string
    {
        $e = fn ($s) => e((string) $s);
        $items = '<li>PNG print file: 3600 × 4800 px with a transparent background, sized for a 12 × 16 inch print at 300 dpi</li>';
        if ($d['has_svg']) {
            $items .= '<li>SVG vector file that scales to any size</li>';
        }
        $items .= '<li>Printed size of the artwork: about '.$e($d['width_in']).' × '.$e($d['height_in']).' inches</li>';
        if ($d['scan_dpi']) {
            $items .= '<li>Scanned from the original artwork: about '.$e($d['scan_dpi']).' dpi at that size, so print it a little smaller for the sharpest result</li>';
        }
        $items .= '<li>Best on '.$e($d['best_on']).'</li>';
        $items .= '<li>A README with the print details and licence</li>';
        $items .= '<li>Download size: '.$e($size).'</li>';

        $use = 'Upload the PNG to a print-on-demand service, or print it with DTG, DTF or heat-transfer methods. The transparent background lets the shirt color show through.';
        if ($d['has_svg']) {
            $use .= ' Open the SVG in Inkscape, Illustrator or Cricut Design Space to resize it, change its colors or cut it from vinyl.';
        }
        $use .= ' The design also works on mugs, stickers, tote bags and posters.';

        return '<p><strong>'.$e($d['title']).'</strong> is a print-ready t-shirt design from our '.$e($d['subcategory']).' collection. '.$e($d['intro']).'</p>'
            ."<h2>What's included</h2><ul>{$items}</ul>"
            .'<h2>How to use it</h2><p>'.$e($use).'</p>'
            .'<p>The download is one .zip file.</p>'
            .'<h2>Licence</h2><p>Public domain artwork (CC0 1.0): "'.$e($d['source_title']).'" by '.$e($d['artist'])
            .', from <a href="'.$e($d['source_url']).'" rel="nofollow noopener" target="_blank">'.$e($d['source_site']).'</a>.'
            .' You can use it in personal and commercial projects without giving credit. CC0 does not cover trademarks or the likeness of real people.</p>';
    }

    private function seoTitle(array $d): string
    {
        foreach ([' – Free '.str_replace(' and ', ' & ', $this->files($d)), ' – Free Download', ''] as $suffix) {
            if (mb_strlen($d['title'].$suffix) <= 70) {
                return $d['title'].$suffix;
            }
        }

        return Str::limit($d['title'], 70, '');
    }

    private function seoDescription(array $d): string
    {
        $leads = $d['has_svg']
            ? ["Free {$d['title']} with print-ready transparent PNG and SVG files.", "Free {$d['title']}: print-ready transparent PNG and SVG files.", "Free {$d['title']}: PNG and SVG print files.", "Free {$d['title']}: transparent PNG and SVG files.", "Free {$d['title']} in PNG and SVG.", "Free {$d['title']}: print-ready PNG and SVG files for t-shirts."]
            : ["Free {$d['title']} with a print-ready transparent PNG file.", "Free {$d['title']}: a print-ready transparent PNG file.", "Free {$d['title']}: PNG print file.", "Free {$d['title']}: transparent PNG file.", "Free {$d['title']} as a PNG.", "Free {$d['title']}: a print-ready PNG file for t-shirts."];
        // Whole sentences only, 150–160 characters: try every combination (kept in order) and take the
        // one that keeps the most of the design's own description, then the longest.
        $intro = preg_split('/(?<=[.!?])\s+/u', trim($d['intro'])) ?: [];
        $pool = array_slice(array_merge($intro, ['Print it on t-shirts, mugs, stickers and tote bags.', 'Free for personal and commercial use.',
            'Ready for print-on-demand.', 'Public domain artwork.', 'Free download.', 'No credit needed.']), 0, 10);
        $best = null;
        foreach ($leads as $li => $lead) {
            for ($mask = 0; $mask < (1 << count($pool)); $mask++) {
                $parts = [$lead];
                $own = 0;
                foreach ($pool as $i => $sentence) {
                    if ($mask & (1 << $i)) {
                        $parts[] = $sentence;
                        $own += $i < count($intro) ? 1 : 0;
                    }
                }
                $text = implode(' ', $parts);
                $len = mb_strlen($text);
                if ($len < SeoText::MIN || $len > SeoText::MAX) {
                    continue;
                }
                // keep the design's first sentence if at all possible, then as much of its text as fits
                $score = [($mask & 1) && $intro ? 1 : 0, $own, -$li, $len];
                if ($best === null || $score > $best[0]) {
                    $best = [$score, $text];
                }
            }
        }
        $out = $best[1] ?? $leads[1].' '.($intro[0] ?? '');

        return SeoText::fit($out, (string) setting('site_name', ''));
    }

    private static function firstSentence(string $text): string
    {
        return preg_split('/(?<=[.!?])\s+/u', trim($text))[0] ?? $text;
    }

    private static function humanSize(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }
}
