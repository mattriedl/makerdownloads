<?php

use App\Models\Item;
use App\Support\Images;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * makerdownloads.com: the Galleon's gallery opens with the Frigate MK2's photo (the photo lives in
 * the Frigate's folder, not the Galleon's). Take that one screenshot off the Galleon's gallery,
 * found by comparing pictures with the Frigate's thumbnail. The image file itself stays on disk.
 */
return new class extends Migration
{
    public array $removed = [];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        $galleon = Item::where('id', 294)->where('title', 'Galleon from Printed Scenery')->first();
        $frigate = Item::where('id', 291)->where('title', 'Frigate MK2 from Printed Scenery')->first();
        if (! $galleon || ! $frigate || ! ($ref = $this->hash($frigate->thumbnail))) {
            return;
        }
        foreach (DB::table('item_screenshots')->where('item_id', $galleon->id)->get() as $shot) {
            $h = $this->hash($shot->path);
            if ($h !== null && $this->distance($h, $ref) <= 8) {
                DB::table('item_screenshots')->where('id', $shot->id)->delete();
                Images::forget($shot->path);
                $this->removed[] = $shot->path;
            }
        }
        Log::info('drop_frigate_photo_from_galleon', ['removed' => $this->removed]);
        SiteData::flush();
    }

    public function down(): void
    {
    }

    /** 64-bit difference hash as a bit string. */
    private function hash(?string $path): ?string
    {
        $disk = Storage::disk('public');
        if (blank($path) || ! $disk->exists($path) || ! ($src = @imagecreatefromstring($disk->get($path)))) {
            return null;
        }
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $src, 0, 0, 0, 0, 9, 8, imagesx($src), imagesy($src));
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $a = imagecolorat($small, $x, $y);
                $b = imagecolorat($small, $x + 1, $y);
                $la = (($a >> 16) & 255) + (($a >> 8) & 255) + ($a & 255);
                $lb = (($b >> 16) & 255) + (($b >> 8) & 255) + ($b & 255);
                $bits .= $la > $lb ? '1' : '0';
            }
        }

        return $bits;
    }

    private function distance(string $a, string $b): int
    {
        return count(array_diff_assoc(str_split($a), str_split($b)));
    }
};
