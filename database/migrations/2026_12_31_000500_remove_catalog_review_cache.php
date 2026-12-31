<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/** The temporary catalog review (Dec 31, 2026) is finished: remove its working files. */
return new class extends Migration
{
    public function up(): void
    {
        File::deleteDirectory(storage_path('app/private/catalog-review'));
    }

    public function down(): void
    {
    }
};
