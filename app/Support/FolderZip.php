<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemLink;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

/**
 * Builds a zip of library files while sending it: nothing is written to disk, the download
 * starts at once, and large packs are fine (ZIP64). Already-compressed files are stored as-is,
 * the rest are deflated at a fast level so the server is never the bottleneck.
 */
class FolderZip
{
    /** @param array<string, string> $files absolute path => name inside the zip */
    public static function stream(array $files, string $downloadName): StreamedResponse
    {
        $storeOnly = array_map('strtolower', (array) config('downloads.store_only_extensions', []));

        return new StreamedResponse(function () use ($files, $storeOnly) {
            @set_time_limit(0); // ZipStream flushes PHP's output buffers itself (flushOutput)

            $zip = new ZipStream(
                sendHttpHeaders: false,
                defaultCompressionMethod: CompressionMethod::DEFLATE,
                defaultDeflateLevel: 1,
                enableZip64: true,
                flushOutput: true,
            );

            foreach ($files as $path => $name) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $zip->addFileFromPath(
                    fileName: $name,
                    path: $path,
                    compressionMethod: in_array($ext, $storeOnly, true) ? CompressionMethod::STORE : null,
                );
            }

            $zip->finish();
        }, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.addcslashes($downloadName, '"\\').'"',
            'Cache-Control' => 'no-store, private',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /** e.g. "gobertown-townfolks-stl.zip", or "gobertown-townfolks.zip" for an all-formats button. */
    public static function fileName(Item $item, ItemLink $link): string
    {
        $formats = $link->formatList();
        $suffix = $formats ? '-'.implode('-', array_slice($formats, 0, 3)) : '';

        return Str::slug($item->slug ?: $item->title).$suffix.'.zip';
    }
}
