<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Library folder links can leave out sub-folders (one relative path per line), e.g. a collection
 * folder whose sub-folders are separate items.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_links', function (Blueprint $table) {
            $table->text('exclude_paths')->nullable()->after('formats');
        });
    }

    public function down(): void
    {
        Schema::table('item_links', function (Blueprint $table) {
            $table->dropColumn('exclude_paths');
        });
    }
};
