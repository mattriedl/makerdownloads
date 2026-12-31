<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Small WebP copies of uploaded images, so a list of 24 items doesn't download 24 full-size uploads.
 *
 * The copy is made the first time a page asks for it and then served straight from
 * storage/app/public/resized (no PHP involved). Falls back to the original if GD can't do it.
 *
 * Item previews (preview()) carry a subtle site-name watermark on copies 300 px wide or more:
 * small text in the bottom-right corner, plus a very faint diagonal repeat on large copies.
 * Only the copies are marked; uploaded originals are never changed, and pages link to the
 * marked copies instead of the originals. Setting `image_watermark` (default on) turns it off,
 * `image_watermark_text` replaces the site's domain name.
 */
class Images
{
    /** Never upscale; never try to decode huge files on a web request. */
    private const MAX_SOURCE_BYTES = 8 * 1024 * 1024;

    /** Copies narrower than this are never watermarked (list icons, gallery thumbnails). */
    public const WATERMARK_MIN_WIDTH = 300;

    /** Folder of the watermarked copies inside each width folder; bump it to remake them all. */
    public const WATERMARK_DIR = 'wm1';

    /** Folder of the small, unmarked item preview copies (keyed names too). */
    public const PLAIN_KEYED_DIR = 'p1';

    public static function url(?string $path, int $width): ?string
    {
        return static::serve($path, $width, false);
    }

    /** An item picture (thumbnail or screenshot): like url(), with the site watermark. */
    public static function preview(?string $path, int $width): ?string
    {
        return static::serve($path, $width, static::watermarkText() !== null && $width >= self::WATERMARK_MIN_WIDTH, true);
    }

    /**
     * The watermarked copy's URL only if it has been made already (sitemaps list hundreds of
     * items and must not make every copy in one request), else null.
     */
    public static function readyPreview(?string $path, int $width): ?string
    {
        if (blank($path)) {
            return null;
        }
        $mark = static::watermarkText() !== null && $width >= self::WATERMARK_MIN_WIDTH;
        $resized = static::resizedPath($path, $width, $mark, true);
        $disk = Storage::disk('public');

        return $disk->exists($resized)
            ? asset('storage/'.$resized).'?v='.substr(md5((string) $disk->lastModified($path)), 0, 6)
            : null;
    }

    private static function serve(?string $path, int $width, bool $mark, bool $keyed = false): ?string
    {
        if (blank($path)) {
            return null;
        }

        $resized = static::resizedPath($path, $width, $mark, $keyed);
        $disk = Storage::disk('public');

        if ($disk->exists($resized) || static::make($path, $resized, $width, $mark)) {
            return asset('storage/'.$resized).'?v='.substr(md5((string) $disk->lastModified($path)), 0, 6);
        }

        return asset('storage/'.$path);
    }

    /**
     * Where the copy lives. Item previews ($keyed, always for watermarked copies) get a keyed file
     * name, so a copy's address doesn't give away where the original is.
     */
    public static function resizedPath(string $path, int $width, bool $watermarked = false, bool $keyed = false): string
    {
        $path = ltrim($path, '/');
        if ($watermarked || $keyed) {
            $key = substr(hash_hmac('sha256', $path, (string) config('app.key')), 0, 32);

            return 'resized/'.$width.'/'.($watermarked ? self::WATERMARK_DIR : self::PLAIN_KEYED_DIR).'/'.substr($key, 0, 2).'/'.$key.'.webp';
        }

        return 'resized/'.$width.'/'.preg_replace('/\.[^.\/]+$/', '', $path).'.webp';
    }

    /** The watermark text, or null when watermarks are off. */
    public static function watermarkText(): ?string
    {
        if (! filter_var(setting('image_watermark', true), FILTER_VALIDATE_BOOL)) {
            return null;
        }
        $text = trim((string) setting('image_watermark_text', ''));
        if ($text === '') {
            $text = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST));
        }

        return $text !== '' ? $text : null;
    }

    /** Remove every resized copy of an image (after it is replaced or deleted). */
    public static function forget(?string $path): void
    {
        if (blank($path)) {
            return;
        }
        $disk = Storage::disk('public');
        foreach ($disk->directories('resized') as $dir) {
            $disk->delete(static::resizedPath($path, (int) basename($dir)));
            $disk->delete(static::resizedPath($path, (int) basename($dir), true));
            $disk->delete(static::resizedPath($path, (int) basename($dir), false, true));
        }
    }

    private static function make(string $path, string $target, int $width, bool $mark = false): bool
    {
        $disk = Storage::disk('public');

        try {
            if (! function_exists('imagewebp') || ! $disk->exists($path) || $disk->size($path) > self::MAX_SOURCE_BYTES) {
                return false;
            }

            $source = @imagecreatefromstring($disk->get($path));
            if (! $source) {
                return false;
            }

            $w = imagesx($source);
            $h = imagesy($source);
            $newW = min($width, $w);
            $newH = max(1, (int) round($h * $newW / $w));

            $canvas = imagecreatetruecolor($newW, $newH);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $w, $h);
            if ($mark && ($text = static::watermarkText()) !== null) {
                static::watermark($canvas, $text);
            }

            ob_start();
            imagewebp($canvas, null, 80);
            $disk->put($target, ob_get_clean());

            return true;
        } catch (Throwable $e) {
            Log::warning("Could not resize {$path}: ".$e->getMessage());

            return false;
        }
    }

    /** Draw the watermark on a GD image: corner text, and a faint diagonal repeat on large images. */
    public static function watermark(\GdImage $img, string $text): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        imagealphablending($img, true);
        $font = resource_path('fonts/DejaVuSans-Bold.ttf');
        $ttf = function_exists('imagettftext') && is_readable($font);

        // GD alpha: 0 = solid, 127 = invisible.
        $light = imagecolorallocatealpha($img, 255, 255, 255, 58);
        $dark = imagecolorallocatealpha($img, 0, 0, 0, 80);

        if (! $ttf) {
            $fw = imagefontwidth(3) * strlen($text);
            $x = max(2, $w - $fw - 8);
            $y = max(2, $h - imagefontheight(3) - 6);
            imagestring($img, 3, $x + 1, $y + 1, $text, $dark);
            imagestring($img, 3, $x, $y, $text, $light);
            imagealphablending($img, false);

            return;
        }

        $size = max(8.0, min(26.0, $w * 0.022));
        $box = imagettfbbox($size, 0, $font, $text);
        $tw = abs($box[2] - $box[0]);
        $th = abs($box[7] - $box[1]);
        $pad = (int) round($size * 0.8);

        // Faint diagonal repeat across large pictures, so cropping the corner doesn't remove it.
        if ($w >= 600 && $h >= 300) {
            $faintLight = imagecolorallocatealpha($img, 255, 255, 255, 114);
            $faintDark = imagecolorallocatealpha($img, 0, 0, 0, 119);
            $big = $size * 1.5;
            $bb = imagettfbbox($big, 0, $font, $text);
            $stepX = (int) (abs($bb[2] - $bb[0]) * 1.9);
            $stepY = (int) ($big * 7);
            for ($row = 0, $y = (int) ($stepY / 2); $y < $h + $stepY; $y += $stepY, $row++) {
                for ($x = -$stepX + ($row % 2) * (int) ($stepX / 2); $x < $w; $x += $stepX) {
                    imagettftext($img, $big, 25, $x + 1, $y + 1, $faintDark, $font, $text);
                    imagettftext($img, $big, 25, $x, $y, $faintLight, $font, $text);
                }
            }
        }

        $x = max($pad, $w - $tw - $pad);
        $y = max($th + $pad, $h - $pad);
        imagettftext($img, $size, 0, $x + 1, $y + 1, $dark, $font, $text);
        imagettftext($img, $size, 0, $x, $y, $light, $font, $text);
        imagealphablending($img, false);
    }
}
