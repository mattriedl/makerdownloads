<?php

use App\Console\Commands\LibraryImport;
use App\Jobs\PingIndexNow;
use App\Models\Item;
use App\Models\ItemLink;
use App\Models\Tag;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * makerdownloads.com (Dec 2026): item pages that leave out formats the pack really holds.
 *
 * The library classifier kept only the four most common formats of a pack and did not know DWG,
 * so laser-cut packs with SVG, EPS, AI, PDF, CDR, DWG and DXF were listed as "SVG, EPS, AI, PDF"
 * (tags, "Formats:", intro sentence, short description, file type) and had no CDR, DWG or DXF
 * button, while the download box ("Contains …") showed the real files.
 *
 * For every item with library-folder downloads, this reads the files those downloads deliver and
 * adds each missing format, using the classifier's own format lists (models for miniatures and
 * CNC models, design formats for the rest; preview pictures and archives are never added). The
 * listed formats keep their order and the missing ones follow, most files first. Items whose
 * format text no longer matches what the import wrote (edited by hand) are left alone and logged.
 * Items that already have one button per format get a button for each added format. Slugs,
 * counts and dates stay as they are. Changed pages are sent to IndexNow. Runs only on the
 * makerdownloads.com install.
 */
return new class extends Migration
{
    private const MODELS = ['stl', 'obj', '3mf', 'lys', 'ctb', 'chitubox', 'cbddlp', 'blend', 'fbx', 'ztl', 'step', 'stp', 'gcode'];

    private const DESIGN = ['svg', 'eps', 'ai', 'pdf', 'psd', 'dxf', 'dwg', 'cdr', 'tif', 'tiff'];

    /** Items changed, slug => added format names (for the log and the tests). */
    public array $changed = [];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $cats = DB::table('categories')->get(['id', 'name', 'parent_id'])->keyBy('id');
        $urls = [];
        $skipped = [];

        foreach (Item::query()->orderBy('id')->cursor() as $item) {
            $links = ItemLink::where('item_id', $item->id)->where('is_active', true)->orderBy('sort_order')->get();
            $whole = $links->filter(fn (ItemLink $l) => $l->isFolder() && $l->formatList() === []);
            if ($whole->isEmpty()) {
                continue;                                   // outside links and hosted zips are not library packs
            }

            $cat = $cats[$item->category_id] ?? null;
            $top = $cat && $cat->parent_id ? ($cats[$cat->parent_id]->name ?? '') : ($cat->name ?? '');
            $addable = in_array($top, ['Tabletop Miniatures', 'CNC Models'], true) ? self::MODELS : self::DESIGN;

            // What the whole-pack downloads really hold, by extension.
            $count = [];
            $paths = [];
            foreach ($whole as $link) {
                foreach ($link->folderFiles() as $abs => $name) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (isset($paths[$abs]) || ! in_array($ext, $addable, true)) {
                        continue;
                    }
                    $paths[$abs] = true;
                    $count[$ext] = ($count[$ext] ?? 0) + 1;
                }
            }

            $names = array_values(array_filter(array_map('trim', explode(',', (string) $item->file_type))));
            $missing = [];                                   // name => [extensions, files]
            foreach ($count as $ext => $n) {
                $name = LibraryImport::FORMAT_NAMES[$ext] ?? strtoupper($ext);
                if (in_array($name, $names, true)) {
                    continue;
                }
                $missing[$name]['exts'][] = $ext;
                $missing[$name]['files'] = ($missing[$name]['files'] ?? 0) + $n;
            }
            if ($missing === []) {
                continue;
            }
            $order = array_flip($addable);
            uksort($missing, fn ($a, $b) => [$missing[$b]['files'], $order[$missing[$a]['exts'][0]]] <=> [$missing[$a]['files'], $order[$missing[$b]['exts'][0]]]);
            $newNames = array_merge($names, array_keys($missing));

            // The format text as the import wrote it; anything else was edited by hand.
            $oldFmt = $this->fmtText($names);
            $newFmt = $this->fmtText($newNames);
            $desc = (string) $item->description;
            if (! str_contains($desc, '<li>Formats: '.e($oldFmt).'</li>')) {
                $skipped[] = $item->slug;

                continue;
            }

            // A button per added format, where the item already has one per format.
            $all = $whole->first();
            $perFormat = $links->filter(fn (ItemLink $l) => $l->isFolder() && $l->formatList() !== []);
            $newLinks = [];
            if ($whole->count() === 1 && $perFormat->isNotEmpty()) {
                $sort = (int) $links->max('sort_order');
                foreach ($missing as $name => $m) {
                    $probe = new ItemLink(['type' => ItemLink::TYPE_FOLDER, 'file_path' => $all->file_path,
                        'formats' => implode(',', $m['exts']), 'exclude_paths' => $all->exclude_paths]);
                    $files = $probe->folderFiles();
                    if ($files === []) {
                        continue;
                    }
                    $bytes = array_sum(array_map(fn ($f) => @filesize($f) ?: 0, array_keys($files)));
                    $newLinks[] = ['label' => "{$name} files", 'type' => ItemLink::TYPE_FOLDER, 'file_path' => $all->file_path,
                        'formats' => implode(',', $m['exts']), 'exclude_paths' => $all->exclude_paths,
                        'file_size' => $this->humanSize($bytes), 'sort_order' => ++$sort, 'is_active' => true];
                }
            }

            $desc = str_replace('<li>Formats: '.e($oldFmt).'</li>', '<li>Formats: '.e($newFmt).'</li>', $desc);
            $desc = str_replace(' in '.e($oldFmt).' format', ' in '.e($newFmt).' format', $desc);
            $desc = str_replace('comes as '.e($oldFmt), 'comes as '.e($newFmt), $desc);
            if ($newLinks) {
                $labels = array_merge($links->pluck('label')->all(), array_column($newLinks, 'label'));
                $desc = preg_replace('#<li>Download options: .*?</li>#u', '<li>Download options: '.e(implode(', ', $labels)).'</li>', $desc, 1);
            }
            $short = (string) $item->short_description;
            $short = str_replace(['('.$oldFmt.')', ': '.$oldFmt.' graphics'], ['('.$newFmt.')', ': '.$newFmt.' graphics'], $short);

            DB::transaction(function () use ($item, $desc, $short, $newNames, $newLinks) {
                DB::table('items')->where('id', $item->id)->update([      // updated_at left alone on purpose
                    'description' => $desc,
                    'short_description' => Str::limit($short, 300, '…'),
                    'file_type' => LibraryImport::fileType($newNames),
                ]);
                foreach ($newLinks as $link) {
                    $item->links()->create($link);
                }
                $tagIds = [];
                foreach ($newNames as $name) {
                    $tagIds[] = Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
                }
                $item->tags()->syncWithoutDetaching($tagIds);
            });

            $this->changed[$item->slug] = array_keys($missing);
            if (in_array($item->status, ['published', 'scheduled'], true) && $item->published_at && now()->gte($item->published_at)) {
                $urls[] = url('/download/'.$item->slug);
            }
        }

        Log::info('list_every_item_format: '.count($this->changed).' items given their missing formats', [
            'changed' => $this->changed, 'skipped_hand_edited' => $skipped,
        ]);

        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1'] as $key) {
            Cache::forget($key);
        }
        foreach (array_chunk($urls, 500) as $chunk) {
            PingIndexNow::dispatch($chunk);
        }
    }

    public function down(): void
    {
        // Adds true facts and download buttons; nothing to undo automatically.
    }

    /** The import's wording: "STL, OBJ", or "STL, plus files packed in a 7Z / RAR archive". */
    private function fmtText(array $names): string
    {
        $archives = array_values(array_intersect(array_map('strtoupper', $names), ['RAR', '7Z']));
        $others = array_values(array_diff($names, $archives));

        return $archives
            ? ($others ? implode(', ', $others).', plus files packed in a '.implode(' / ', $archives).' archive' : 'files packed in a '.implode(' / ', $archives).' archive')
            : ($names ? implode(', ', $names) : 'the original files');
    }

    private function humanSize(float $bytes): string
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
