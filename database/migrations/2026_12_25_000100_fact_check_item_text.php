<?php

use App\Jobs\PingIndexNow;
use App\Models\ItemLink;
use App\Support\LinkContents;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * makerdownloads.com fact-check (Dec 2026): item text that no longer matches the item.
 *
 *  1. Titles: typos ("Cemetary", "Minatures", "Globin"), a title that claimed 50 designs for a
 *     pack holding one (Grunge), and the floral alphabet that has no A–E set.
 *  2. Stale text: short description, description and SEO fields still naming an older title.
 *  3. Items moved out of T-Shirt Designs on Dec 22 (laser-cut and clip-art packs) still described
 *     as "print-ready design files for t-shirts, mugs…" with a "T-Shirt Design Files" SEO title.
 *  4. "From our X collection" naming the category an item was moved out of.
 *  5. Jewelry (rings, pendants) described as CNC woodcarving reliefs.
 *  6. File counts that included the preview image ("7 files in STL format" for 6 STL + 1 JPG).
 *  7. "Pick a single format" on items that have no per-format download option.
 *
 * Only text columns change, with plain queries: slugs (URLs), counts, ratings and dates stay as
 * they are. Changed pages are sent to IndexNow. Runs only on the makerdownloads.com install.
 */
return new class extends Migration
{
    /** slug => corrected title */
    private const TITLES = [
        'cemetary-walls' => 'Cemetery Walls',
        'cemetary-gate' => 'Cemetery Gate',
        'comet-lord-minatures' => 'Comet Lord Miniatures',
        'cloreheaven-globin-grotto' => 'Cloreheaven Goblin Grotto',
        'grunge-t-shirt-designs-collection-2' => 'Grunge T-Shirt Design',
        'mandala-floral-alphabet' => 'Mandala Floral Alphabet (F–Z)',
        'big-castle' => 'Big Castle',
        'bsg-miniatures-ruined-walls' => 'BSG Miniatures Ruined Walls',
    ];

    /** Extra sentence for the intro paragraph, slug => HTML. */
    private const NOTES = [
        'mandala-floral-alphabet' => ' It covers the letters F to Z in four sets (F–J, K–O, P–T and U–Z); there is no A–E set.',
        'grunge-t-shirt-designs-collection-2' => ' It holds one grunge-style design as an EPS file, with JPG previews.',
    ];

    private const PREVIEW_EXT = ['JPG', 'JPEG', 'JFIF', 'PNG', 'WEBP', 'GIF'];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $cats = DB::table('categories')->get(['id', 'name', 'slug', 'parent_id'])->keyBy('id');
        $site = (string) setting('site_name', 'our site');
        $urls = [];

        foreach (DB::table('items')->orderBy('id')->cursor() as $item) {
            $row = (array) $item;
            $orig = $row;
            $cat = $cats[$row['category_id']] ?? null;
            $parent = $cat && $cat->parent_id ? ($cats[$cat->parent_id] ?? null) : null;

            // 1. Titles
            if (isset(self::TITLES[$row['slug']])) {
                $row['title'] = self::TITLES[$row['slug']];
            }

            // 2. Text still naming an older title ("Old Title: …" in the short description).
            $short = (string) $row['short_description'];
            $old = Str::before($short, ': ');
            if ($old !== '' && $old !== $short && ! str_starts_with($short, $row['title'].': ')) {
                $row = $this->replaceTitle($row, $old);
            }

            $desc = (string) $row['description'];

            // 4. Collection name = the item's own category.
            if ($cat) {
                $desc = preg_replace('/from our .+? collection/u', 'from our '.e($cat->name).' collection', $desc, 1);
                $row['short_description'] = preg_replace('/from our .+? collection/u', 'from our '.$cat->name.' collection', (string) $row['short_description'], 1);
            }

            $fmtHtml = preg_match('#<li>Formats: (.*?)</li>#u', $desc, $m) ? $m[1] : null;
            $fmtText = $fmtHtml !== null ? html_entity_decode($fmtHtml, ENT_QUOTES | ENT_HTML5) : null;
            $formatNames = array_values(array_filter(array_map('trim', explode(',', (string) $row['file_type']))));
            $titleHtml = e($row['title']);

            // 3. Graphics packs still using the t-shirt wording.
            if ($parent && $parent->name === 'Graphics & Icons' && str_contains($desc, 'print-ready design pack') && $fmtText !== null) {
                $files = preg_match('#<li>Files: (\d+)</li>#', $desc, $fm) ? (int) $fm[1] : 0;
                $intro = "<strong>{$titleHtml}</strong> is a graphics pack from our ".e($cat->name).' collection.'
                    .($files ? " It contains {$files} ".($files === 1 ? 'file' : 'files')." in {$fmtHtml} format." : '');
                $desc = $this->replaceIntro($desc, $intro);
                $desc = $this->replaceUse($desc, 'Open the files in your design software, or in your cutting machine software for laser and craft projects.');
                $row['short_description'] = Str::limit("{$row['title']}: {$fmtText} graphics for design, craft and print projects.", 300, '…');
                $row['seo_title'] = $this->seoTitle($row['title'], ' – Free Graphics');
                $fmt = $formatNames ? implode(', ', array_slice($formatNames, 0, 3)) : 'original';
                $row['seo_description'] = $this->seoDescription('Download '.Str::limit($row['title'], 60, '')
                    .": {$fmt} graphics for design, craft, laser cutting and print projects. Free download, ready to use in your favourite software.", $site);
            }

            // 5. Jewelry is not a woodcarving relief.
            if ($cat && $cat->slug === 'jewelry' && str_contains($desc, '3D relief model from') && $fmtText !== null) {
                $desc = $this->replaceIntro($desc, "<strong>{$titleHtml}</strong> is a 3D jewelry model from our Jewelry collection. It comes as {$fmtHtml} with a JPG preview render.");
                $desc = $this->replaceUse($desc, 'Open the STL in your slicer or jewelry CAD software and scale it to the size you need; for a ring, check the inner diameter against the ring size you want. Jewelers usually print models like this in castable resin or wax and cast them in metal, and they also print on a standard resin printer. Flat pendants can also be carved as small reliefs on a CNC machine with a fine ball-nose bit.');
                $row['short_description'] = Str::limit("{$row['title']}: free 3D jewelry model ({$fmtText}) for resin 3D printing, wax casting and jewelry CAD software.", 300, '…');
                $row['seo_title'] = $this->seoTitle($row['title'], ' – Free STL Jewelry Model');
                $fmt = $formatNames ? implode(', ', array_slice($formatNames, 0, 3)) : 'STL';
                $row['seo_description'] = $this->seoDescription('Download '.Str::limit($row['title'], 60, '')
                    .", a free 3D jewelry model in {$fmt} format for resin 3D printing and wax casting. Scale it to size in your slicer or jewelry CAD software.", $site);
            }

            $links = ItemLink::where('item_id', $row['id'])->where('is_active', true)->orderBy('sort_order')->get();
            $formatOptions = $links->contains(fn ($l) => $l->formatList() !== []);

            // 6. File counts without the preview pictures, when the listed formats have no picture type.
            $first = $links->first();
            if ($first && $first->isFolder() && $first->formatList() === [] && $fmtText !== null
                && ! array_intersect(self::PREVIEW_EXT, array_map('strtoupper', preg_split('/[^A-Za-z0-9]+/', $fmtText)))
                && ($links->count() === 1 || $formatOptions)) {
                $c = LinkContents::for($first);
                $models = $c['files'] - $c['previews'];
                if ($c['files'] > 0 && $c['previews'] > 0 && $models >= 1) {
                    $word = $models === 1 ? 'file' : 'files';
                    $desc = preg_replace('#<li>Files: \d+</li>#', "<li>Files: {$models}</li>", $desc, 1);
                    $desc = preg_replace('/It contains \d+ files? in /u', "It contains {$models} {$word} in ", $desc, 1);
                }
            }

            // 7. Only items with per-format options can "pick a single format".
            if (! $formatOptions) {
                $desc = str_replace(' Pick a single format to keep the download small.', '', $desc);
            }

            if (isset(self::NOTES[$row['slug']]) && ! str_contains($desc, trim(self::NOTES[$row['slug']]))) {
                $desc = preg_replace('#</p>#', self::NOTES[$row['slug']].'</p>', $desc, 1);
            }

            $row['description'] = $desc;

            $update = array_diff_assoc(array_intersect_key($row, array_flip(['title', 'short_description', 'description', 'seo_title', 'seo_description'])), $orig);
            if ($update) {
                DB::table('items')->where('id', $row['id'])->update($update);  // updated_at left alone on purpose
                if (in_array($row['status'], ['published', 'scheduled'], true) && $row['published_at'] && now()->gte($row['published_at'])) {
                    $urls[] = url('/download/'.$row['slug']);
                }
            }
        }

        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1'] as $key) {
            Cache::forget($key);
        }
        if ($urls) {
            foreach (array_chunk($urls, 500) as $chunk) {
                PingIndexNow::dispatch($chunk);
            }
        }
    }

    public function down(): void
    {
        // Text corrections; nothing to undo automatically.
    }

    /** @param array<string, mixed> $row */
    private function replaceTitle(array $row, string $old): array
    {
        $new = $row['title'];
        $row['short_description'] = Str::replaceFirst($old, $new, (string) $row['short_description']);
        $row['description'] = str_replace('<strong>'.e($old).'</strong>', '<strong>'.e($new).'</strong>', (string) $row['description']);
        if (str_starts_with((string) $row['seo_title'], $old)) {
            $suffix = Str::after((string) $row['seo_title'], $old);
            $row['seo_title'] = $this->seoTitle($new, $suffix);
        }
        if (str_contains((string) $row['seo_description'], $old)) {
            $row['seo_description'] = $this->fit(str_replace($old, $new, (string) $row['seo_description']));
        }

        return $row;
    }

    private function replaceIntro(string $desc, string $intro): string
    {
        return preg_replace('#^<p>.*?</p>#us', '<p>'.$intro.'</p>', $desc, 1);
    }

    private function replaceUse(string $desc, string $text): string
    {
        return preg_replace('#(<h2>How to use it</h2><p>).*?(</p>)#us', '${1}'.e($text).'${2}', $desc, 1);
    }

    private function seoTitle(string $title, string $suffix): string
    {
        $t = Str::limit($title, 70 - mb_strlen($suffix), '');

        return Str::limit(trim($t).$suffix, 70, '');
    }

    /** The importer's rule: 150–160 characters. */
    private function seoDescription(string $text, string $site): string
    {
        foreach ([" Free to download from {$site}.", ' Updated regularly.', ' Download now.'] as $extra) {
            if (mb_strlen($text) >= 150) {
                break;
            }
            $text .= $extra;
        }

        return $this->fit($text);
    }

    private function fit(string $text): string
    {
        if (mb_strlen($text) > 160) {
            $cut = mb_substr($text, 0, 159);
            $text = rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ') ?: 159), ' ,.;:-–').'.';
        }
        while (mb_strlen($text) < 150) {
            $text .= ' Free.';
        }

        return mb_substr($text, 0, 160);
    }
};
