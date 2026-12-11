<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Item;
use App\Models\Page;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalAndProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);
    }

    private function notice(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Maker', 'role' => 'owner', 'email' => 'jane@example.com',
            'address' => "1 Main St\nSpringfield", 'work' => 'My Goblin Warband miniature set',
            'infringing_urls' => route('items.show', Item::published()->firstOrFail()),
            'good_faith' => '1', 'accuracy' => '1', 'signature' => 'Jane Maker',
        ], $overrides);
    }

    public function test_a_copyright_notice_is_filed_and_opens_a_report_on_the_item(): void
    {
        $item = Item::published()->firstOrFail();
        $this->get(route('copyright.create', ['item' => $item->slug]))->assertOk()
            ->assertSee('Submit a copyright notice')->assertSee(route('items.show', $item), false);

        $this->post(route('copyright.store'), $this->notice())
            ->assertRedirect(route('copyright.create'))->assertSessionHas('status');

        $msg = ContactMessage::latest('id')->firstOrFail();
        $this->assertStringStartsWith('Copyright notice (DMCA)', $msg->subject);
        $this->assertStringContainsString('Electronic signature: Jane Maker', $msg->message);
        $this->assertTrue(Report::where('item_id', $item->id)->where('type', 'dmca')->exists());
    }

    public function test_a_notice_needs_the_sworn_statements_and_signature(): void
    {
        $this->post(route('copyright.store'), $this->notice(['good_faith' => null, 'accuracy' => null, 'signature' => '']))
            ->assertSessionHasErrors(['good_faith', 'accuracy', 'signature']);
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_legal_pages_load_with_the_site_email_and_seo(): void
    {
        $this->artisan('pages:load-legal')->assertSuccessful();

        foreach (['about', 'privacy-policy', 'terms-of-service', 'dmca', 'cookie-policy'] as $slug) {
            $page = Page::where('slug', $slug)->firstOrFail();
            $this->assertStringNotContainsString('{{', $page->body, $slug);
            $this->assertLessThanOrEqual(70, mb_strlen($page->seo_title), $slug);
            $this->assertTrue(mb_strlen($page->seo_description) >= 150 && mb_strlen($page->seo_description) <= 160, $slug);
            $this->get(route('pages.show', $slug))->assertOk();
        }
        $this->get(route('pages.show', 'terms-of-service'))->assertSee('Premium memberships')->assertSee('not endorsed by us', false);
        $this->get(route('pages.show', 'dmca'))->assertSee('Counter-notification')->assertSee('href="/copyright-notice"', false);
    }

    public function test_protection_carries_its_message_for_visitors_and_spares_staff(): void
    {
        $this->get('/')->assertSee('data-protect="This function has been disabled on this website."', false);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/')->assertDontSee('data-protect=', false);
        $this->actingAs($admin)->get('/?preview_protection=1')->assertSee('data-protect=', false);
    }
}
