<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);
    }

    public function test_empty_category_is_noindexed_and_left_out_of_the_sitemap(): void
    {
        $empty = Category::create(['name' => 'Empty Shelf', 'slug' => 'empty-shelf', 'is_active' => true]);
        $full = Item::published()->firstOrFail()->category;

        $this->get(route('categories.show', $empty))->assertOk()->assertSee('noindex', false);
        $this->get(route('categories.show', $full))->assertOk()->assertDontSee('<meta name="robots" content="noindex', false);

        $xml = $this->get(route('sitemap.section', 'categories'))->assertOk()->getContent();
        $this->assertStringNotContainsString('/category/empty-shelf', $xml);
        $this->assertStringContainsString(route('categories.show', $full), $xml);
    }

    public function test_every_page_has_a_share_image(): void
    {
        $html = $this->get(route('categories.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<meta property="og:image" content="https?:\/\/[^"]+"/', $html);
    }

    public function test_listing_pages_have_full_length_descriptions(): void
    {
        foreach (['popular', 'latest', 'top-rated', 'categories.index', 'contact', 'blog.index'] as $name) {
            $html = $this->get(route($name))->assertOk()->getContent();
            preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);
            $len = mb_strlen(html_entity_decode($m[1] ?? '', ENT_QUOTES));
            $this->assertTrue($len >= 150 && $len <= 160, "{$name} description is {$len} characters");
        }
    }

    public function test_paged_listings_get_their_own_title_and_description(): void
    {
        $one = $this->get(route('latest'))->getContent();
        $two = $this->get(route('latest', ['page' => 2]))->getContent();
        preg_match('/<title>(.*?)<\/title>/', $one, $t1);
        preg_match('/<title>(.*?)<\/title>/', $two, $t2);
        $this->assertNotSame($t1[1], $t2[1]);
        $this->assertStringContainsString('Page 2', $t2[1]);
        $this->assertMatchesRegularExpression('/<meta name="description" content="Page 2: /', $two);
    }

    public function test_long_titles_drop_the_site_name_instead_of_running_past_70(): void
    {
        $item = Item::published()->firstOrFail();
        $item->update(['seo_title' => str_repeat('Long title ', 6).'end']);   // 69 characters
        preg_match('/<title>(.*?)<\/title>/', $this->get(route('items.show', $item))->getContent(), $m);
        $this->assertLessThanOrEqual(70, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringNotContainsString(' | ', $m[1]);
    }

    public function test_listing_headings_do_not_skip_a_level(): void
    {
        $html = $this->get(route('categories.show', Item::published()->firstOrFail()->category))->getContent();
        preg_match_all('/<h([1-6])\b/', $html, $m);
        $prev = 0;
        foreach ($m[1] as $level) {
            $this->assertLessThanOrEqual($prev + 1, (int) $level, 'heading levels: '.implode('', $m[1]));
            $prev = (int) $level;
        }
    }

    public function test_tag_pages_and_robots(): void
    {
        $tag = \App\Models\Tag::firstOrCreate(['slug' => 'stl'], ['name' => 'stl']);
        $html = $this->get(route('tags.show', $tag))->assertOk()->getContent();
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);
        $len = mb_strlen(html_entity_decode($m[1], ENT_QUOTES));
        $this->assertTrue($len >= 150 && $len <= 160, "tag description is {$len}");
        $this->assertStringContainsString('STL downloads', $html);
        $this->get('/robots.txt')->assertSee('Disallow: /copyright-notice?');
    }

    public function test_migration_fills_empty_category_text_and_refits_short_item_descriptions(): void
    {
        $sci = Category::create(['name' => 'Sci-Fi', 'slug' => 'sci-fi', 'is_active' => true]);
        $mine = Category::create(['name' => 'Holidays', 'slug' => 'holidays', 'is_active' => true, 'description' => 'Written by the admin.']);
        $item = Item::published()->firstOrFail();
        $item->update(['seo_description' => 'Download Cartoon Owl Layered Cut File, a free cut file in SVG, DXF, PDF format for laser cutters, Cricut and Silhouette. Free to download. Updated regularly.']);
        $short = Item::published()->where('id', '!=', $item->id)->firstOrFail();

        $short->update(['seo_description' => 'A free CNC relief model in STL format for routers, ready for Aspire, Carveco and ArtCAM woodcarving and other relief carving software too.']);

        (require database_path('migrations/2027_01_01_000200_site_audit_descriptions.php'))->up();

        $sci->refresh();
        $this->assertGreaterThanOrEqual(150, mb_strlen($sci->description));
        $this->assertSame($sci->description, $sci->seo_description);
        $this->assertSame('Written by the admin.', $mine->fresh()->description);   // admin text kept
        $this->assertNotNull($mine->fresh()->seo_description);

        $this->assertStringNotContainsString('Updated regularly', $item->fresh()->seo_description);
        $len = mb_strlen($short->fresh()->seo_description);
        $this->assertTrue($len >= 150 && $len <= 160, "item description is {$len}");
        $this->assertSame(0, DB::table('items')->where('seo_description', 'like', '%Updated regularly%')->count());
    }
}
