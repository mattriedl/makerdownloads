<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Item pictures are now served as watermarked copies under resized/{width}/wm1/ with keyed file
 * names. The older plain copies of item pictures (resized/{width}/items/..., screenshots/...,
 * thumbnails/...) had addresses that follow from the original's, so they go; small list icons are
 * remade on demand. Blog and other images keep their copies. Originals are never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $disk = Storage::disk('public');
        if (! $disk->exists('resized')) {
            return;
        }
        foreach ($disk->directories('resized') as $widthDir) {
            foreach (['items', 'screenshots', 'thumbnails'] as $sub) {
                if ($disk->exists("{$widthDir}/{$sub}")) {
                    $disk->deleteDirectory("{$widthDir}/{$sub}");
                }
            }
        }
    }

    public function down(): void
    {
        // Copies are remade on demand.
    }
};
