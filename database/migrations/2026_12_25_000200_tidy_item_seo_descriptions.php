<?php

use App\Jobs\PingIndexNow;
use App\Support\SeoText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * makerdownloads.com: meta descriptions the library import cut mid-phrase to fit 160 characters
 * ("…ready for your.", "…Free to.") or padded with "Free. Free.". Rewritten in whole sentences
 * (App\Support\SeoText). Only descriptions still exactly as the import wrote them are touched, so
 * an admin's own wording is kept. Runs only on the makerdownloads.com install.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $cats = DB::table('categories')->get(['id', 'name', 'slug', 'parent_id'])->keyBy('id');
        $site = (string) setting('site_name', 'our site');
        $urls = [];

        foreach (DB::table('items')->orderBy('id')->cursor(['id', 'slug', 'title', 'file_type', 'category_id', 'seo_description', 'status', 'published_at']) as $item) {
            $cat = $cats[$item->category_id] ?? null;
            $parent = $cat && $cat->parent_id ? ($cats[$cat->parent_id] ?? null) : null;
            if (! $cat || ! $parent) {
                continue;
            }
            $current = (string) $item->seo_description;
            $formats = array_values(array_filter(array_map('trim', explode(',', (string) $item->file_type))));

            $imported = str_ends_with($current, ' Free. Free.');
            foreach (['mini', 'tshirt', 'cnc', 'jewelry', 'graphics'] as $kind) {
                if ($current === $this->legacy($this->template($kind, $item->title, $formats), $site)) {
                    $imported = true;
                    break;
                }
            }
            if (! $imported) {
                continue;
            }

            $kind = match ($parent->name) {
                'Tabletop Miniatures' => 'mini',
                'T-Shirt Designs' => 'tshirt',
                'CNC Models' => $cat->slug === 'jewelry' ? 'jewelry' : 'cnc',
                default => 'graphics',
            };
            $new = SeoText::fit($this->template($kind, $item->title, $formats), $site);
            if ($new !== $current) {
                DB::table('items')->where('id', $item->id)->update(['seo_description' => $new]);
                if (in_array($item->status, ['published', 'scheduled'], true) && $item->published_at && now()->gte($item->published_at)) {
                    $urls[] = url('/download/'.$item->slug);
                }
            }
        }

        foreach (array_chunk($urls, 500) as $chunk) {
            PingIndexNow::dispatch($chunk);
        }
    }

    public function down(): void
    {
        // Text corrections; nothing to undo automatically.
    }

    private function template(string $kind, string $title, array $formats): string
    {
        $fmt = $formats ? implode(', ', array_slice($formats, 0, 3)) : ($kind === 'graphics' ? 'original' : 'STL');
        $title = Str::limit($title, 60, '');

        return match ($kind) {
            'mini' => "Download {$title}, a 3D-printable tabletop miniature in {$fmt} format. Free files for resin and FDM printers, ready for your slicer.",
            'tshirt' => "Download {$title}: print-ready {$fmt} design files for t-shirts, mugs, stickers and cutting machines like Cricut and Silhouette.",
            'cnc' => "Download {$title}, a free 3D relief model in {$fmt} format for CNC routers, ready for Aspire, Carveco and ArtCAM woodcarving.",
            'jewelry' => "Download {$title}, a free 3D jewelry model in {$fmt} format for resin 3D printing and wax casting. Scale it to size in your slicer or jewelry CAD software.",
            default => "Download {$title}: {$fmt} graphics for design, craft, laser cutting and print projects. Free download, ready to use in your favourite software.",
        };
    }

    /** What the library import used to write: cut at 160 characters, padded to 150. */
    private function legacy(string $text, string $site): string
    {
        foreach ([" Free to download from {$site}.", ' Updated regularly.', ' Download now.'] as $extra) {
            if (mb_strlen($text) >= 150) {
                break;
            }
            $text .= $extra;
        }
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
