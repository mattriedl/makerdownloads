<?php

use App\Models\Category;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * makerdownloads.com (Jan 2, 2027, Matt's choice): Didactical Games was listed as laser cut files,
 * but its download holds only PNG photos of finished toys and no cut files. Unpublished (made a
 * draft, reversible); its page redirects to its category meanwhile.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }
        $item = DB::table('items')->where('id', 263)->where('title', 'Didactical Games')
            ->whereIn('status', ['published', 'scheduled'])->first();
        if (! $item) {
            return;
        }
        DB::table('items')->where('id', $item->id)->update(['status' => 'draft', 'updated_at' => now()]);
        $cat = DB::table('categories')->where('id', $item->category_id)->first();
        if ($cat) {
            DB::table('redirects')->updateOrInsert(['from_path' => '/download/'.$item->slug],
                ['to_url' => '/category/'.$cat->slug, 'status_code' => 302, 'created_at' => now(), 'updated_at' => now()]);
            Category::whereIn('id', array_filter([$cat->id, $cat->parent_id]))->get()->each->refreshItemsCount();
        }
        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
    }
};
