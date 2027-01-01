<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Support\Tools;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToolPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);
    }

    public function test_hub_lists_every_tool(): void
    {
        $response = $this->get('/tools')->assertOk()->assertSee('Free maker tools');
        foreach (Tools::all() as $slug => $tool) {
            $response->assertSee(route('tools.show', $slug), false)->assertSee($tool['title']);
        }
    }

    public function test_each_tool_page_renders_its_widget_text_and_faq(): void
    {
        foreach (Tools::all() as $slug => $tool) {
            $this->get("/tools/{$slug}")
                ->assertOk()
                ->assertSee('<h1 class="font-display text-4xl font-bold">'.e($tool['title']).'</h1>', false)
                ->assertSee('data-tool="'.$tool['widget'].'"', false)
                ->assertSee('nothing is uploaded')
                ->assertSee('"@type":"FAQPage"', false)
                ->assertSee('<title>'.e($tool['seo_title']), false)
                ->assertSee('<meta name="description" content="'.e($tool['seo_description']).'">', false);
        }
    }

    public function test_tool_seo_fields_follow_the_site_standard(): void
    {
        foreach (Tools::all() as $slug => $tool) {
            $this->assertLessThanOrEqual(70, mb_strlen($tool['seo_title']), $slug);
            $this->assertGreaterThanOrEqual(150, mb_strlen($tool['seo_description']), $slug);
            $this->assertLessThanOrEqual(160, mb_strlen($tool['seo_description']), $slug);
            $this->assertDoesNotMatchRegularExpression('/\b(19|20)\d{2}\b/', $tool['seo_title'].$tool['title'].$tool['seo_description'], $slug);
        }
    }

    public function test_unknown_tool_is_a_404(): void
    {
        $this->get('/tools/not-a-tool')->assertNotFound();
    }

    public function test_tools_are_in_the_pages_sitemap(): void
    {
        $xml = $this->get('/sitemaps/pages.xml')->assertOk()->getContent();
        $this->assertStringContainsString(route('tools.index'), $xml);
        foreach (Tools::slugs() as $slug) {
            $this->assertStringContainsString(route('tools.show', $slug), $xml);
        }
    }

    public function test_menu_migration_adds_tools_once_before_blog(): void
    {
        MenuItem::where('url', '/tools')->delete();
        $migration = require database_path('migrations/2027_01_01_000100_add_tools_menu_link.php');
        $migration->up();
        $migration->up();

        $header = MenuItem::where('menu', 'header')->orderBy('sort_order')->pluck('url')->all();
        $this->assertSame(1, MenuItem::where('url', '/tools')->count());
        $this->assertSame(array_search('/blog', $header) - 1, array_search('/tools', $header));
        $this->get('/')->assertSee('href="/tools"', false)->assertSee(route('tools.index'), false);
    }
}
