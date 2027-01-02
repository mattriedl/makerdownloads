<?php

use App\Models\Item;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * makerdownloads.com: Chaos Warrior's download no longer carries the other pack's photo, so its
 * "Download size" line says the new size (the item's file size), not the old one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        $item = Item::where('id', 150)->where('title', 'Chaos Warrior')->first();
        if (! $item || blank($item->file_size)) {
            return;
        }
        $html = preg_replace('#<li>Download size: [^<]*</li>#', '<li>Download size: '.e($item->file_size).'</li>', (string) $item->description, 1);
        if ($html !== $item->description) {
            $item->forceFill(['description' => $html])->save();
            Log::info('chaos_warrior_download_size: '.$item->file_size);
        }
    }

    public function down(): void
    {
    }
};
