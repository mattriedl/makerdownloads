<?php

use App\Models\Category;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * makerdownloads.com (Dec 31, 2026, Matt's choice): Chaos Warrior shows the Modular Town Ruins
 * photo and its folder holds no picture of the miniature, so it is unpublished (made a draft,
 * reversible) until it has its own picture. Its page redirects to its category meanwhile.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        $item = DB::table('items')->where('id', 150)->where('title', 'Chaos Warrior')->where('status', 'published')->first();
        if (! $item) {
            return;
        }
        DB::table('items')->where('id', $item->id)->update(['status' => 'draft']);
        $cat = DB::table('categories')->where('id', $item->category_id)->first();
        if ($cat) {
            DB::table('redirects')->updateOrInsert(['from_path' => '/download/'.$item->slug],
                ['to_url' => '/category/'.$cat->slug, 'status_code' => 302, 'created_at' => now(), 'updated_at' => now()]);
            $ids = array_filter([$cat->id, $cat->parent_id]);
            Category::whereIn('id', $ids)->get()->each->refreshItemsCount();
        }
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
    }
};
