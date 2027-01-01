<?php

use App\Models\MenuItem;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;

/** Adds "Tools" to the header menu once (before Blog when there is one). Admin edits stay untouched. */
return new class extends Migration
{
    public function up(): void
    {
        // A fresh install has no menu yet: DefaultsSeeder creates it, Tools included.
        if (! MenuItem::where('menu', 'header')->exists() || MenuItem::where('url', '/tools')->exists()) {
            return;
        }
        $blog = MenuItem::where('menu', 'header')->whereNull('parent_id')->where('url', '/blog')->first();
        $order = $blog?->sort_order ?? ((int) MenuItem::where('menu', 'header')->max('sort_order') + 1);
        if ($blog) {
            MenuItem::where('menu', 'header')->whereNull('parent_id')->where('sort_order', '>=', $order)->increment('sort_order');
        }
        MenuItem::create(['menu' => 'header', 'label' => 'Tools', 'url' => '/tools', 'sort_order' => $order]);
        SiteData::flush();
    }

    public function down(): void
    {
        MenuItem::where('menu', 'header')->where('url', '/tools')->delete();
        SiteData::flush();
    }
};
