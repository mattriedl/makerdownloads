<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Small item preview copies (list icons, gallery thumbnails) now use keyed names too
 * (resized/{width}/p1/). Remove the plain-named copies made since the previous clean-up, whose
 * addresses follow from the original's. Blog and other images keep their copies.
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
