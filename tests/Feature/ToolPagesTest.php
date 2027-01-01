<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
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

    public function test_guests_get_the_daily_limit_and_wait_on_basic_tools(): void
    {
        $this->postJson('/tools/image-converter/use')->assertOk()
            ->assertJson(['allowed' => true, 'tier' => 'guest', 'wait' => 15, 'limit' => 5, 'remaining' => 4]);
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/tools/svg-to-png/use')->assertJson(['allowed' => true]);
        }
        $this->postJson('/tools/dpi-converter/use')->assertJson(['allowed' => false, 'reason' => 'limit', 'limit' => 5]);
    }

    public function test_account_tools_and_batches_need_an_account(): void
    {
        $this->postJson('/tools/stencil-maker/use')->assertJson(['allowed' => false, 'reason' => 'account']);
        $this->postJson('/tools/image-converter/use', ['batch' => true])->assertJson(['allowed' => false, 'reason' => 'account']);

        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/tools/stencil-maker/use')
            ->assertJson(['allowed' => true, 'tier' => 'account', 'wait' => 5, 'limit' => 50, 'remaining' => 49]);
        $this->actingAs($user)->postJson('/tools/image-converter/use', ['batch' => true])->assertJson(['allowed' => true]);
    }

    public function test_tool_pages_describe_the_allowance(): void
    {
        $this->get('/tools/png-to-svg')->assertSee('Downloading the result needs a free account')
            ->assertSee(route('tools.sign-in', 'png-to-svg'), false)
            ->assertSee('data-gate=', false);
        $this->get('/tools/image-converter')->assertSee('Free without an account: 5 downloads a day, with a 15-second wait.');
        $this->actingAs(User::factory()->create())->get('/tools/image-converter')->assertSee('Signed in: 50 downloads a day, with a 5-second wait.');
    }

    public function test_sign_in_link_returns_to_the_tool(): void
    {
        $this->get('/tools/png-to-dxf/sign-in')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/tools/png-to-dxf/sign-in')->assertRedirect(route('tools.show', 'png-to-dxf'));
    }
}
