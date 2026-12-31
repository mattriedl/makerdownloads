<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * TEMPORARY (Dec 31, 2026), makerdownloads.com catalog review: a read-only list of every item
 * (drafts and scheduled ones too) and contact sheets of their thumbnails, for the category,
 * duplicate and thumbnail check. Answers only to the secret token whose SHA-256 is below (the
 * token itself is not in this public repo); anything else is a plain 404. Changes nothing.
 * Remove this controller and its routes once the review is finished.
 */
class CatalogSnapshotController extends Controller
{
    private const TOKEN_SHA256 = '09f5142107e741d4f6516ad1fea0dde1c9df060f7447c37e278336da478195d4';

    private function guard(string $token): void
    {
        abort_unless(hash_equals(self::TOKEN_SHA256, hash('sha256', $token)), 404);
        @set_time_limit(180);
    }

    public function categories(string $token)
    {
        $this->guard($token);
        $counts = DB::table('items')->select('category_id', 'status', DB::raw('count(*) as n'))
            ->groupBy('category_id', 'status')->get()->groupBy('category_id');

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'items_total' => DB::table('items')->count(),
            'categories' => DB::table('categories')->orderBy('id')->get(['id', 'parent_id', 'name', 'slug', 'is_active', 'items_count', 'description', 'seo_title', 'seo_description'])
                ->map(fn ($c) => (array) $c + ['by_status' => ($counts[$c->id] ?? collect())->pluck('n', 'status')]),
            'pending_library' => $this->pendingLibrary(),
        ], 200, ['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
    }

    public function items(Request $request, string $token)
    {
        $this->guard($token);
        $per = min(200, max(1, (int) $request->query('per', 100)));
        $page = max(1, (int) $request->query('page', 1));
        $withFiles = $request->boolean('files', true);
        $query = Item::query()->orderBy('id');
        $total = (clone $query)->count();
        $items = $query->forPage($page, $per)->with(['links', 'screenshots', 'tags'])->get();

        $rows = $items->map(function (Item $item) use ($withFiles) {
            $ext = [];
            $seen = [];
            if ($withFiles) {
                foreach ($item->links->where('is_active', true) as $link) {
                    if (! $link->isFolder()) {
                        continue;
                    }
                    foreach ($link->folderFiles() as $abs => $name) {
                        if (isset($seen[$abs])) {
                            continue;
                        }
                        $seen[$abs] = true;
                        $e = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: '(none)';
                        $ext[$e] = ($ext[$e] ?? 0) + 1;
                    }
                }
                arsort($ext);
            }
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</li>', '</p>', '<br>'], ["\n", "\n", "\n"], (string) $item->description)))));

            return [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->title,
                'status' => $item->status,
                'published_at' => optional($item->published_at)->toIso8601String(),
                'created_at' => optional($item->created_at)->toIso8601String(),
                'updated_at' => optional($item->updated_at)->toIso8601String(),
                'category_id' => $item->category_id,
                'short' => $item->short_description,
                'desc_len' => mb_strlen($text),
                'desc' => Str::limit($text, 900, '…'),
                'file_type' => $item->file_type,
                'file_size' => $item->file_size,
                'license' => $item->license,
                'publisher' => $item->publisher,
                'seo_title' => $item->seo_title,
                'seo_description' => $item->seo_description,
                'noindex' => (bool) $item->noindex,
                'downloads' => $item->download_count,
                'thumb' => $this->imageInfo($item->thumbnail),
                'thumbnail_credit' => $item->thumbnail_credit,
                'shots' => $item->screenshots->sortBy('sort_order')->map(fn ($s) => $this->imageInfo($s->path, false))->values(),
                'tags' => $item->tags->pluck('name')->values(),
                'links' => $item->links->sortBy('sort_order')->map(fn (ItemLink $l) => [
                    'id' => $l->id, 'label' => $l->label, 'type' => $l->type, 'active' => (bool) $l->is_active,
                    'path' => $l->file_path, 'formats' => $l->formats, 'exclude' => $l->exclude_paths,
                    'host' => $l->url ? parse_url($l->url, PHP_URL_HOST) : null, 'size' => $l->file_size,
                    'broken' => (bool) $l->is_broken,
                ])->values(),
                'files' => $ext,
            ];
        });

        return response()->json(['page' => $page, 'per' => $per, 'total' => $total, 'items' => $rows],
            200, ['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
    }

    /** A JPEG grid of thumbnails (id under each), for looking over image quality. */
    public function sheet(Request $request, string $token, int $n)
    {
        $this->guard($token);
        $per = min(60, max(4, (int) $request->query('per', 40)));
        $cols = 8;
        $tw = 220;
        $th = 150;
        $items = Item::query()->orderBy('id')->forPage(max(1, $n), $per)->get(['id', 'thumbnail']);
        $rows = (int) ceil(max(1, $items->count()) / $cols);
        $img = imagecreatetruecolor($cols * $tw, $rows * ($th + 16));
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        $red = imagecolorallocate($img, 220, 0, 0);
        imagefill($img, 0, 0, $white);
        $disk = Storage::disk('public');
        foreach ($items->values() as $i => $item) {
            $x = ($i % $cols) * $tw;
            $y = intdiv($i, $cols) * ($th + 16);
            $src = null;
            if ($item->thumbnail && $disk->exists($item->thumbnail) && $disk->size($item->thumbnail) < 12 * 1024 * 1024) {
                $src = @imagecreatefromstring($disk->get($item->thumbnail));
            }
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                $s = min(($tw - 4) / $w, $th / $h);
                imagecopyresampled($img, $src, $x + 2 + (int) (($tw - 4 - $w * $s) / 2), $y + (int) (($th - $h * $s) / 2), 0, 0, (int) ($w * $s), (int) ($h * $s), $w, $h);
                imagedestroy($src);
                imagestring($img, 3, $x + 4, $y + $th + 1, '#'.$item->id.' '.$w.'x'.$h, $black);
            } else {
                imagestring($img, 3, $x + 4, $y + $th + 1, '#'.$item->id.' NO IMAGE', $red);
            }
        }
        ob_start();
        imagejpeg($img, null, 82);

        return response(ob_get_clean(), 200, ['Content-Type' => 'image/jpeg', 'X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
    }

    private function imageInfo(?string $path, bool $hash = true): ?array
    {
        if (blank($path)) {
            return null;
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return ['path' => $path, 'missing' => true];
        }
        $abs = $disk->path($path);
        $size = @getimagesize($abs);
        $info = ['path' => $path, 'w' => $size[0] ?? null, 'h' => $size[1] ?? null, 'bytes' => $disk->size($path)];
        if ($hash) {
            $info['md5'] = md5_file($abs);
            $info['ahash'] = $this->ahash($abs);
        }

        return $info;
    }

    /** 64-bit average hash (hex) for spotting near-identical pictures. */
    private function ahash(string $abs): ?string
    {
        if (@filesize($abs) > 12 * 1024 * 1024) {
            return null;
        }
        $src = @imagecreatefromstring((string) @file_get_contents($abs));
        if (! $src) {
            return null;
        }
        $small = imagecreatetruecolor(8, 8);
        imagecopyresampled($small, $src, 0, 0, 0, 0, 8, 8, imagesx($src), imagesy($src));
        imagedestroy($src);
        $vals = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $c = imagecolorat($small, $x, $y);
                $vals[] = (($c >> 16) & 255) * 0.299 + (($c >> 8) & 255) * 0.587 + ($c & 255) * 0.114;
            }
        }
        $mean = array_sum($vals) / 64;
        $bits = '';
        foreach ($vals as $v) {
            $bits .= $v >= $mean ? '1' : '0';
        }

        return implode('', array_map(fn ($b) => str_pad(dechex(bindec($b)), 4, '0', STR_PAD_LEFT), str_split($bits, 16)));
    }

    /** Rows of the classified library list that are not on the site yet. */
    private function pendingLibrary(): array
    {
        $csv = '/srv/library/_scan/items_v3.csv';
        if (! is_readable($csv)) {
            return ['readable' => false];
        }
        $have = array_flip(ItemLink::where('type', ItemLink::TYPE_FOLDER)->pluck('file_path')->all());
        $rec = '/srv/library/_scan/imported-paths.txt';
        foreach (is_readable($rec) ? file($rec, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $p) {
            $have[$p] = true;
        }
        $fh = fopen($csv, 'r');
        $head = fgetcsv($fh);
        $out = [];
        $statuses = [];
        while (($r = fgetcsv($fh)) !== false) {
            if (count($r) !== count($head)) {
                continue;
            }
            $row = array_combine($head, $r);
            $statuses[$row['status'] ?? ''] = ($statuses[$row['status'] ?? ''] ?? 0) + 1;
            if (isset($have[$row['path'] ?? ''])) {
                continue;
            }
            $out[] = array_intersect_key($row, array_flip(['id', 'path', 'title', 'category', 'subcategory', 'status', 'formats', 'kind', 'thumb_key']));
        }
        fclose($fh);

        return ['readable' => true, 'columns' => $head, 'statuses' => $statuses, 'not_on_site' => $out];
    }
}
