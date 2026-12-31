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

    /** A JPEG grid of the pictures inside one item's library folder (first 16), file name under each. */
    public function folderSheet(string $token, int $id)
    {
        $this->guard($token);
        $item = Item::with('links')->findOrFail($id);
        $files = [];
        foreach ($item->links as $link) {
            if ($link->isFolder()) {
                foreach ($link->folderFiles() as $abs => $name) {
                    if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $name) && @filesize($abs) < 12 * 1024 * 1024) {
                        $files[$abs] = $name;
                    }
                }
            }
        }
        $files = array_slice($files, 0, 16, true);
        $cols = 4;
        $tw = 300;
        $th = 220;
        $rows = (int) ceil(max(1, count($files)) / $cols);
        $img = imagecreatetruecolor($cols * $tw, $rows * ($th + 16));
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);
        $i = 0;
        foreach ($files as $abs => $name) {
            $x = ($i % $cols) * $tw;
            $y = intdiv($i, $cols) * ($th + 16);
            if ($src = @imagecreatefromstring((string) file_get_contents($abs))) {
                $w = imagesx($src);
                $h = imagesy($src);
                $s = min(($tw - 4) / $w, $th / $h);
                imagecopyresampled($img, $src, $x + 2, $y, 0, 0, (int) ($w * $s), (int) ($h * $s), $w, $h);
                imagedestroy($src);
            }
            imagestring($img, 2, $x + 4, $y + $th + 2, Str::limit($name, 45, '…'), $black);
            $i++;
        }
        ob_start();
        imagejpeg($img, null, 82);

        return response(ob_get_clean(), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'no-store']);
    }

    /** A JPEG grid of thumbnails (id under each), for looking over image quality. */
    public function sheet(Request $request, string $token, int $n)
    {
        $this->guard($token);
        $per = min(60, max(4, (int) $request->query('per', 40)));
        $cols = 8;
        $tw = 220;
        $th = 150;
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))));
        $items = $ids
            ? Item::query()->whereIn('id', array_slice($ids, 0, 60))->orderBy('id')->get(['id', 'thumbnail'])
            : Item::query()->orderBy('id')->forPage(max(1, $n), $per)->get(['id', 'thumbnail']);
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

    private const CUT = ['svg', 'dxf', 'dwg', 'cdr', 'ai', 'eps', 'pdf', 'lbrn', 'lbrn2', 'studio3', 'fcm', 'xcs', 'plt'];

    private const MODEL = ['stl', 'obj', '3mf', 'lys', 'ctb', 'chitubox', 'cbddlp', 'blend', 'fbx', 'ztl', 'step', 'stp', 'gcode', 'rlf', 'crv', 'crv3d', 'v3m'];

    private function cacheDir(): string
    {
        $dir = storage_path('app/private/catalog-review');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** Work out and keep each item's features (files, image checks), a chunk per request. */
    public function features(Request $request, string $token)
    {
        $this->guard($token);
        $from = (int) $request->query('from', 0);
        $limit = min(400, max(1, (int) $request->query('limit', 200)));
        $force = $request->boolean('force');
        $started = microtime(true);
        $done = 0;
        $last = $from;
        foreach (Item::query()->where('id', '>=', $from)->orderBy('id')->limit($limit)->with(['links', 'screenshots'])->get() as $item) {
            if (microtime(true) - $started > 40) {
                break;
            }
            $file = $this->cacheDir().'/'.$item->id.'.json';
            $stamp = optional($item->updated_at)->timestamp.'-'.$item->thumbnail;
            if (! $force && is_file($file) && (json_decode((string) file_get_contents($file), true)['stamp'] ?? null) === $stamp) {
                $last = $item->id;
                continue;
            }
            $ext = [];
            $set = [];
            foreach ($item->links->where('is_active', true) as $link) {
                if ($link->isFolder()) {
                    foreach ($link->folderFiles() as $abs => $name) {
                        if (isset($set[$name])) {
                            continue;
                        }
                        $set[$name] = (int) @filesize($abs);
                        $e = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: '-';
                        $ext[$e] = ($ext[$e] ?? 0) + 1;
                    }
                } elseif ($link->file_path) {
                    $set['hosted:'.basename($link->file_path)] = 0;
                    $e = strtolower(pathinfo($link->file_path, PATHINFO_EXTENSION)) ?: '-';
                    $ext['hosted-'.$e] = ($ext['hosted-'.$e] ?? 0) + 1;
                } elseif ($link->url) {
                    $ext['url'] = ($ext['url'] ?? 0) + 1;
                }
            }
            arsort($ext);
            ksort($set);
            $sizes = array_values(array_filter($set));
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $item->description))));
            file_put_contents($file, json_encode([
                'stamp' => $stamp,
                'ext' => $ext,
                'files' => count($set),
                'set' => $set ? substr(md5(json_encode($set)), 0, 12) : null,
                'sizes' => $sizes ? substr(md5(json_encode(array_count_values(array_map('strval', $sizes)))), 0, 12) : null,
                'paths' => $item->links->pluck('file_path')->filter()->unique()->values()->all(),
                'names' => array_slice(array_map(fn ($n, $b) => strtolower(basename($n)).':'.$b, array_keys($set), $set), 0, 600),
                'desc_len' => mb_strlen($text),
                'thumb' => $this->quality($item->thumbnail),
                'shots' => $item->screenshots->count(),
            ]));
            $done++;
            $last = $item->id;
        }
        $remaining = Item::query()->where('id', '>', $last)->count();

        return response("done {$done} last {$last} remaining {$remaining}\n", 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    /** Size, blankness and sharpness of a picture, with hashes for duplicates. */
    private function quality(?string $path): ?array
    {
        if (blank($path)) {
            return null;
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return ['missing' => true];
        }
        $abs = $disk->path($path);
        $bytes = (int) @filesize($abs);
        $out = ['bytes' => $bytes, 'md5' => substr((string) md5_file($abs), 0, 12)];
        if ($bytes > 12 * 1024 * 1024 || ! ($src = @imagecreatefromstring((string) file_get_contents($abs)))) {
            return $out + ['unreadable' => true];
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $sw = 128;
        $sh = max(8, (int) round($h * $sw / $w));
        $small = imagecreatetruecolor($sw, $sh);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagecopyresampled($small, $src, 0, 0, 0, 0, $sw, $sh, $w, $h);
        imagedestroy($src);
        $lum = [];
        for ($y = 0; $y < $sh; $y++) {
            for ($x = 0; $x < $sw; $x++) {
                $c = imagecolorat($small, $x, $y);
                $lum[$y][$x] = ((($c >> 16) & 255) * 299 + (($c >> 8) & 255) * 587 + ($c & 255) * 114) / 1000;
            }
        }
        $all = array_merge(...$lum);
        $mean = array_sum($all) / count($all);
        $var = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $all)) / count($all);
        $lap = 0;
        $n = 0;
        for ($y = 1; $y < $sh - 1; $y++) {
            for ($x = 1; $x < $sw - 1; $x++) {
                $lap += abs(4 * $lum[$y][$x] - $lum[$y - 1][$x] - $lum[$y + 1][$x] - $lum[$y][$x - 1] - $lum[$y][$x + 1]);
                $n++;
            }
        }
        // 8x8 average hash from the 128-wide copy.
        $bits = '';
        $cells = [];
        for ($gy = 0; $gy < 8; $gy++) {
            for ($gx = 0; $gx < 8; $gx++) {
                $sum = 0;
                $cnt = 0;
                for ($y = (int) ($gy * $sh / 8); $y < (int) (($gy + 1) * $sh / 8); $y++) {
                    for ($x = $gx * 16; $x < ($gx + 1) * 16; $x++) {
                        $sum += $lum[$y][$x];
                        $cnt++;
                    }
                }
                $cells[] = $cnt ? $sum / $cnt : 0;
            }
        }
        $cm = array_sum($cells) / 64;
        foreach ($cells as $v) {
            $bits .= $v >= $cm ? '1' : '0';
        }
        $hash = implode('', array_map(fn ($b) => str_pad(dechex(bindec($b)), 4, '0', STR_PAD_LEFT), str_split($bits, 16)));

        return $out + ['w' => $w, 'h' => $h, 'std' => (int) round(sqrt($var)), 'sharp' => round($lap / max(1, $n), 1), 'ahash' => $hash];
    }

    /**
     * Compact review: one line per item that may be in the wrong category, then duplicate groups
     * and description/thumbnail problems. Reads only what features() kept.
     */
    public function report(Request $request, string $token)
    {
        $this->guard($token);
        $section = (string) $request->query('section', 'summary');
        $cats = DB::table('categories')->get(['id', 'parent_id', 'name'])->keyBy('id');
        $top = fn ($id) => ($c = $cats[$id] ?? null) ? ($c->parent_id ?: $c->id) : 0;
        $items = DB::table('items')->orderBy('id')->get(['id', 'slug', 'title', 'status', 'category_id', 'short_description', 'published_at']);
        $feat = [];
        $missing = 0;
        foreach ($items as $it) {
            $f = $this->cacheDir().'/'.$it->id.'.json';
            if (is_file($f)) {
                $feat[$it->id] = json_decode((string) file_get_contents($f), true);
            } else {
                $missing++;
            }
        }
        $st = fn ($s) => ['published' => 'P', 'scheduled' => 'S', 'draft' => 'D'][$s] ?? '?';
        $extStr = function (array $ext): string {
            $parts = [];
            foreach (array_slice($ext, 0, 7, true) as $e => $n) {
                $parts[] = "{$e}{$n}";
            }

            return implode(',', $parts);
        };
        $lines = [];
        $only = array_filter(array_map('intval', explode(',', (string) $request->query('cats', ''))));
        $kw = (string) $request->query('kw', '/laser|cut file|cutting|svg|dxf|cricut|silhouette|layered|multilayer|multi-layer|ornament|mandala|stencil|scroll ?saw|plywood|acrylic|engrav|box|puzzle|sign\b|papercut|paper cut|kirigami|shadow ?box/i');

        if ($section === 'summary') {
            $byTop = [];
            foreach ($items as $it) {
                $byTop[$cats[$top($it->category_id)]->name ?? '?'][$it->status] = ($byTop[$cats[$top($it->category_id)]->name ?? '?'][$it->status] ?? 0) + 1;
            }

            return response()->json(['items' => count($items), 'features_missing' => $missing, 'by_top' => $byTop], 200, ['Cache-Control' => 'no-store']);
        }

        if ($section === 'lines') {
            // Items in the given top categories (all, or only cut-format / keyword hits with ?hits=1).
            $hits = $request->boolean('hits');
            foreach ($items as $it) {
                $t = $top($it->category_id);
                if ($only && ! in_array($t, $only, true)) {
                    continue;
                }
                $f = $feat[$it->id] ?? ['ext' => []];
                $cut = array_sum(array_intersect_key($f['ext'], array_flip(self::CUT)));
                $model = array_sum(array_intersect_key($f['ext'], array_flip(self::MODEL)));
                if ($hits && ! $cut && ! @preg_match($kw, $it->title)) {
                    continue;
                }
                if ($request->boolean('nocut') && $cut) {
                    continue;
                }
                $lines[] = implode('|', [$it->id, $st($it->status), $it->category_id, "c{$cut}m{$model}", $extStr($f['ext']), Str::limit($it->title, 60, '…')]);
            }

            return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
        }

        if ($section === 'dupes') {
            $groups = [];
            $norm = fn ($t) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(preg_replace('/\b(free|svg|dxf|cut files?|laser cut|bundle|pack|set|collection|design|files?)\b/i', '', $t))));
            foreach ($items as $it) {
                $f = $feat[$it->id] ?? [];
                $keys = ['title:'.$norm($it->title)];
                if (! empty($f['thumb']['md5'])) {
                    $keys[] = 'img:'.$f['thumb']['md5'];
                }
                if (! empty($f['thumb']['ahash']) && ($f['thumb']['std'] ?? 0) > 8) {
                    $keys[] = 'ahash:'.$f['thumb']['ahash'];
                }
                if (! empty($f['set']) && ($f['files'] ?? 0) > 0) {
                    $keys[] = 'files:'.$f['set'];
                }
                if (! empty($f['sizes']) && ($f['files'] ?? 0) > 1) {
                    $keys[] = 'sizes:'.$f['sizes'];
                }
                foreach ($f['paths'] ?? [] as $p) {
                    $keys[] = 'path:'.$p;
                }
                foreach ($keys as $k) {
                    $groups[$k][] = $it->id;
                }
            }
            $byId = $items->keyBy('id');
            foreach ($groups as $k => $ids) {
                $ids = array_values(array_unique($ids));
                if (count($ids) < 2) {
                    continue;
                }
                $lines[] = '## '.Str::limit($k, 70).' ('.count($ids).')';
                foreach (array_slice($ids, 0, 12) as $id) {
                    $it = $byId[$id];
                    $f = $feat[$id] ?? [];
                    $lines[] = implode('|', [$id, $st($it->status), $it->category_id, $f['files'] ?? '?', $extStr($f['ext'] ?? []), Str::limit($it->title, 55, '…'), $it->slug]);
                }
            }

            return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
        }

        if ($section === 'quality') {
            foreach ($items as $it) {
                $f = $feat[$it->id] ?? null;
                $why = [];
                if (! $f) {
                    $why[] = 'nofeatures';
                } else {
                    $th = $f['thumb'];
                    if (! $th) {
                        $why[] = 'no-thumb';
                    } elseif (! empty($th['missing'])) {
                        $why[] = 'thumb-file-missing';
                    } elseif (! empty($th['unreadable'])) {
                        $why[] = 'thumb-unreadable';
                    } else {
                        if (min($th['w'], $th['h']) < (int) $request->query('minpx', 400)) {
                            $why[] = "small{$th['w']}x{$th['h']}";
                        }
                        if ($th['std'] < 6) {
                            $why[] = "blank(std{$th['std']})";
                        }
                        if ($th['sharp'] < (float) $request->query('minsharp', 1.5)) {
                            $why[] = "soft{$th['sharp']}";
                        }
                    }
                    if ($f['desc_len'] < (int) $request->query('mindesc', 200)) {
                        $why[] = "desc{$f['desc_len']}";
                    }
                    if (blank($it->short_description)) {
                        $why[] = 'no-short';
                    }
                    if (($f['files'] ?? 0) === 0) {
                        $why[] = 'no-files';
                    }
                }
                if ($why) {
                    $lines[] = implode('|', [$it->id, $st($it->status), $it->category_id, implode(' ', $why), Str::limit($it->title, 55, '…')]);
                }
            }

            return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
        }

        if ($section === 'overlap') {
            // Items whose files are largely the same files (name + size) as another item's.
            $index = [];
            $own = [];
            foreach ($feat as $id => $f) {
                $names = array_values(array_filter($f['names'] ?? [], fn ($n) => ! preg_match('/^(readme|license|licence|thumbs\.db|.*\.txt:|.*\.url:|.*\.html?:)/', $n) && ! str_ends_with($n, ':0')));
                $own[$id] = count($names);
                foreach ($names as $n) {
                    $index[$n][] = $id;
                }
            }
            $pairs = [];
            foreach ($index as $n => $ids) {
                $ids = array_values(array_unique($ids));
                if (count($ids) < 2 || count($ids) > 30) {
                    continue;
                }
                foreach ($ids as $i => $a) {
                    foreach (array_slice($ids, $i + 1) as $b) {
                        $pairs[$a.'-'.$b] = ($pairs[$a.'-'.$b] ?? 0) + 1;
                    }
                }
            }
            $byId = $items->keyBy('id');
            arsort($pairs);
            foreach ($pairs as $k => $shared) {
                [$a, $b] = array_map('intval', explode('-', $k));
                $small = max(1, min($own[$a], $own[$b]));
                if ($shared < 2 && $small > 1) {
                    continue;
                }
                $pct = (int) round(100 * $shared / $small);
                if ($pct < (int) $request->query('minpct', 50)) {
                    continue;
                }
                $lines[] = "{$shared} shared ({$pct}% of smaller) | ".implode(' || ', array_map(fn ($id) => $id.'|'.$st($byId[$id]->status).'|'.$byId[$id]->category_id.'|'.$own[$id].'|'.Str::limit($byId[$id]->title, 45, '…'), [$a, $b]));
            }

            return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
        }

        if ($section === 'names') {
            $out = [];
            foreach (array_filter(array_map('intval', explode(',', (string) $request->query('ids', '')))) as $id) {
                $out[$id] = array_slice($feat[$id]['names'] ?? [], 0, 80);
            }

            return response()->json($out, 200, ['Cache-Control' => 'no-store']);
        }

        if ($section === 'item') {
            $id = (int) $request->query('id');
            $it = Item::with('links')->findOrFail($id);

            return response()->json(['item' => $it->only(['id', 'slug', 'title', 'status', 'category_id', 'short_description', 'description', 'file_type', 'seo_title', 'seo_description', 'published_at']),
                'links' => $it->links->map->only(['label', 'type', 'file_path', 'formats', 'is_active']), 'features' => $feat[$id] ?? null], 200, ['Cache-Control' => 'no-store']);
        }

        abort(404);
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
