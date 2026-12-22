<?php

use App\Models\Category;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * makerdownloads.com: move items the library import filed in the wrong category.
 * Laser-cut and craft files (CDR/DXF/SVG cut sets) and silhouette clip-art bundles had landed
 * in T-Shirt Designs; some terrain and vehicles were in Fantasy Heroes & NPCs.
 *
 * Only category_id changes, with a plain query, so download/view counts, ratings, dates and
 * URLs (/download/{slug}) stay exactly as they are. An item is moved only while it is still in
 * the category it was found in, so a later admin change is never overwritten. Runs only on the
 * makerdownloads.com install (APP_URL), so tests and other sites skip it.
 */
return new class extends Migration
{
    /** target category slug => [current category slug => [item slugs]] */
    private const MOVES = [
        'laser-cut-craft' => [
            'illustrations-art' => ['arrows-and-feathers', 'boxes', 'cactus-3d', 'carriages', 'colosseum-rome',
                'didactical-games', 'doll-house-2', 'dream-catcher', 'dream-catcher-2', 'dream-catcher-3',
                'dream-catcher-4', 'dream-catcher-6', 'dream-catcher-7', 'dream-catcher-9'],
            'family-occasions' => ['baby', 'baby-mobile-01', 'baby-mobile-02', 'birth-announcement-01',
                'birth-announcement-02', 'children-puzzle', 'family-birthday-01', 'family-birthday-02',
                'family-stand-01', 'family-stand-02', 'family-tree-01', 'family-tree-02', 'fathers-day-signs',
                'recipe-of-a-best-mom-01', 'recipe-of-a-best-mom-02', 'tik-tak-toe'],
            'holidays' => ['christmas-bauble-ornaments', 'christmas-ornaments-craft-files-bundle',
                'christmas-ornaments-set-of-3', 'christmas-pendants', 'christmas-tree-laser-cut-bundle',
                'christmas-trees', 'multilayer-christmas-gnome-cut-file', 'multilayer-christmas-penguin-cut-file',
                'varied-christmas'],
        ],
        'illustrations-clip-art' => [
            'animals-pets' => ['birds', 'bugs', 'cats', 'dogs', 'geometric-animals', 'horses', 'lion', 'wild-animals'],
            'illustrations-art' => ['celtic-trees'],
        ],
        'terrain-scenery' => [
            'fantasy-heroes-npcs' => ['cathedral', 'chapel', 'crypts', 'crypts-ruined', 'eslo-castles-kickstarter',
                'funeral', 'gm-screen-of-doom', 'hedge'],
        ],
        'vehicles-mechs' => [
            'fantasy-heroes-npcs' => ['coach-of-darkness', 'hearse'],
        ],
        'monsters-creatures' => [
            'terrain-scenery' => ['graveyard-elemental'],
        ],
    ];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $cat = DB::table('categories')->pluck('id', 'slug');
        $touched = [];

        foreach (self::MOVES as $to => $groups) {
            if (! isset($cat[$to])) {
                continue;
            }
            foreach ($groups as $from => $slugs) {
                if (! isset($cat[$from])) {
                    continue;
                }
                $moved = DB::table('items')
                    ->whereIn('slug', $slugs)
                    ->where('category_id', $cat[$from])
                    ->update(['category_id' => $cat[$to]]);  // updated_at left alone on purpose
                if ($moved) {
                    $touched[$to] = $touched[$from] = true;
                }
            }
        }

        // Stored item counts for the categories involved and their parents.
        $ids = DB::table('categories')->whereIn('slug', array_keys($touched))->pluck('id')->all();
        $ids = array_merge($ids, DB::table('categories')->whereIn('id', $ids)->whereNotNull('parent_id')->pluck('parent_id')->all());
        Category::whereIn('id', array_unique($ids))->get()->each->refreshItemsCount();

        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        // Categories are editable in the admin; nothing to undo automatically.
    }
};
