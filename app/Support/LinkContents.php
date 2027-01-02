<?php

namespace App\Support;

use App\Models\ItemLink;
use Illuminate\Support\Facades\Cache;

/**
 * What a download option actually gives the visitor, in plain words: the file that arrives
 * (a .zip, or a single file as-is), how many files are inside, by type, and any packed
 * archives (RAR, 7Z) that need an unzip tool to open.
 *
 * Folder links are read from the library, so the result is cached per link for a day and
 * whenever the link changes (its updated_at is part of the key).
 */
class LinkContents
{
    /** Archive types a visitor needs a tool such as 7-Zip to open. */
    public const PACKED = ['rar', '7z', 'zip', 'tar', 'gz'];

    /** Picture types that only travel along as previews in a folder of other files. */
    private const PREVIEWS = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif'];

    /**
     * @return array{
     *   delivery: string, delivered_as: string, files: int, by_type: array<string,int>,
     *   packed: list<string>, previews: int, summary: string
     * }
     */
    public static function for(ItemLink $link): array
    {
        if (! $link->isFolder()) {
            return self::simple($link);
        }

        return Cache::remember('link_contents_'.$link->id.'_'.$link->updated_at?->timestamp, now()->addDay(), function () use ($link) {
            $files = $link->folderFiles();
            // One file is sent as itself (DownloadController::go), whether the link is that file or a folder holding one.
            $single = count($files) === 1;
            $byType = [];
            foreach ($files as $name) {
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'other';
                $byType[$ext] = ($byType[$ext] ?? 0) + 1;
            }
            arsort($byType);

            // In a pack that is otherwise models or vectors, pictures are previews, not the product.
            $nonPictures = array_diff_key($byType, array_flip(self::PREVIEWS));
            $previews = $nonPictures ? array_sum(array_intersect_key($byType, array_flip(self::PREVIEWS))) : 0;
            $packed = array_values(array_intersect(array_keys($byType), self::PACKED));
            $ext = $single ? strtolower(pathinfo((string) array_key_first(array_flip($files)), PATHINFO_EXTENSION)) : 'zip';

            return [
                'delivery' => $single ? 'file' : 'zip',
                'delivered_as' => '.'.$ext,
                'files' => count($files),
                'by_type' => $byType,
                'packed' => $packed,
                'previews' => $previews,
                'summary' => self::describe($byType, $previews),
            ];
        });
    }

    /** "9 STL, 8 OBJ" (preview pictures left to their own note). */
    public static function describe(array $byType, int $previews = 0): string
    {
        $parts = [];
        foreach ($byType as $ext => $n) {
            if ($previews && in_array($ext, self::PREVIEWS, true)) {
                continue;
            }
            $parts[] = $n.' '.strtoupper($ext);
        }
        if ($previews) {
            $parts[] = $previews.' preview '.($previews === 1 ? 'image' : 'images');
        }

        return implode(', ', $parts);
    }

    /** Hosted files and outside links: what we can say without reading the file. */
    private static function simple(ItemLink $link): array
    {
        $ext = strtolower(pathinfo((string) ($link->file_path ?: parse_url((string) $link->url, PHP_URL_PATH)), PATHINFO_EXTENSION));

        // A zip we host: read its list of files, so the option can say what is inside.
        if ($link->type === ItemLink::TYPE_HOSTED && $ext === 'zip') {
            $inside = Cache::remember('link_contents_'.$link->id.'_'.$link->updated_at?->timestamp, now()->addDay(), function () use ($link) {
                $path = \Illuminate\Support\Facades\Storage::disk('local')->path((string) $link->file_path);
                $zip = new \ZipArchive;
                if (! is_file($path) || $zip->open($path, \ZipArchive::RDONLY) !== true) {
                    return null;
                }
                $byType = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = (string) $zip->getNameIndex($i);
                    if (! str_ends_with($name, '/')) {
                        $e = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'other';
                        $byType[$e] = ($byType[$e] ?? 0) + 1;
                    }
                }
                $zip->close();

                return $byType;
            });
            if ($inside) {
                return [
                    'delivery' => 'zip',
                    'delivered_as' => '.zip',
                    'files' => array_sum($inside),
                    'by_type' => $inside,
                    'packed' => array_values(array_intersect(array_keys($inside), self::PACKED)),
                    'previews' => 0,
                    'summary' => self::describe($inside),
                ];
            }
        }

        return [
            'delivery' => $link->isExternal() ? 'external' : 'file',
            'delivered_as' => $ext ? '.'.$ext : '',
            'files' => 1,
            'by_type' => $ext ? [$ext => 1] : [],
            'packed' => in_array($ext, self::PACKED, true) && $ext !== 'zip' ? [$ext] : [],
            'previews' => 0,
            'summary' => '',
        ];
    }
}
