<?php

use App\Models\ItemLink;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * LinkContents now says "the file itself" for a folder option that holds just one file (that is
 * how DownloadController sends it) instead of "one .zip file". Drop the cached descriptions so
 * every download box shows this at once rather than within a day.
 */
return new class extends Migration
{
    public function up(): void
    {
        ItemLink::where('type', ItemLink::TYPE_FOLDER)->select(['id', 'updated_at'])->chunkById(1000, function ($links) {
            foreach ($links as $link) {
                Cache::forget('link_contents_'.$link->id.'_'.$link->updated_at?->timestamp);
            }
        });
    }

    public function down(): void
    {
    }
};
