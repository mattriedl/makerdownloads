<?php

namespace Tests\Feature;

use App\Models\ConsentLog;
use App\Models\Page;
use App\Support\Consent;
use App\Support\Settings;
use App\Support\Themes;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
    }

    private function set(string $key, mixed $value): void
    {
        app(Settings::class)->set($key, $value, 'ads');
    }

    public function test_the_built_in_manager_is_on_by_default(): void
    {
        $this->assertSame('builtin', setting('consent_manager'));
        $this->assertTrue(Consent::enabled());
    }

    public function test_every_theme_shows_the_banner_dialog_and_footer_links(): void
    {
        foreach (array_keys(Themes::ALL) as $theme) {
            app(Settings::class)->set('site_theme', $theme, 'branding');
            $html = $this->get('/')->assertOk()->getContent();

            $this->assertStringContainsString('id="consent-banner"', $html, $theme);
            $this->assertStringContainsString('id="consent-dialog"', $html, $theme);
            $this->assertStringContainsString('id="consent-config"', $html, $theme);
            $this->assertStringContainsString('Reject all', $html, $theme);
            $this->assertStringContainsString('Accept all', $html, $theme);
            $this->assertStringContainsString('data-consent-open', $html, $theme);
            $this->assertStringContainsString('Do Not Sell or Share My Personal Information', $html, $theme);
        }
    }

    public function test_google_analytics_waits_for_consent(): void
    {
        $this->set('google_analytics_id', 'G-TEST123');
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<script type="text/plain" data-consent="analytics"[^>]*data-src="https://www\.googletagmanager\.com/gtag/js\?id=G-TEST123"~', $html);
        $this->assertDoesNotMatchRegularExpression('~<script[^>]*\ssrc="https://www\.googletagmanager\.com~', $html);
    }

    public function test_pasted_tag_manager_code_waits_for_consent(): void
    {
        $this->set('consent_cmp_code', "<script>(function(w,d,s,l,i){})(window,document,'script','dataLayer','GTM-TEST');</script><script async src=\"https://www.googletagmanager.com/gtm.js?id=GTM-TEST\"></script>");
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-consent="analytics"', $html);
        $this->assertStringContainsString('data-src="https://www.googletagmanager.com/gtm.js?id=GTM-TEST"', $html);
        $this->assertStringNotContainsString(' src="https://www.googletagmanager.com/gtm.js', $html);
    }

    public function test_turning_the_manager_off_prints_code_as_entered(): void
    {
        $this->set('consent_manager', 'off');
        $this->set('head_code', '<script src="https://example.com/x.js"></script>');
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<script src="https://example.com/x.js"></script>', $html);
        $this->assertStringNotContainsString('id="consent-banner"', $html);
    }

    public function test_gate_handles_script_types_and_iframes(): void
    {
        $this->assertSame(
            '<script type="application/ld+json">{}</script>',
            Consent::gate('<script type="application/ld+json">{}</script>', 'analytics')
        );
        $this->assertSame(
            '<script type="text/plain" data-consent="advertising" data-type="module" data-src="a.js"></script>',
            Consent::gate('<script type="module" src="a.js"></script>', 'advertising')
        );
        $this->assertSame(
            '<iframe data-consent="functional" data-src="https://www.youtube-nocookie.com/embed/x"></iframe>',
            Consent::gate('<iframe src="https://www.youtube-nocookie.com/embed/x"></iframe>', 'functional')
        );
        $this->assertSame('<script src="a.js"></script>', Consent::gate('<script src="a.js"></script>', 'necessary'));
    }

    public function test_detect_sorts_known_services(): void
    {
        $this->assertSame('advertising', Consent::detect('<script src="https://pagead2.googlesyndication.com/x"></script>'));
        $this->assertSame('analytics', Consent::detect('<script src="https://www.googletagmanager.com/gtm.js"></script>'));
        $this->assertSame('functional', Consent::detect('<script src="https://embed.tawk.to/x"></script>'));
        $this->assertSame('functional', Consent::detect('<script>other()</script>', 'functional'));
    }

    public function test_region_follows_the_cloudflare_country(): void
    {
        $this->get('/', ['CF-IPCountry' => 'DE'])->assertSee('"region":"optin"', false);
        $this->get('/', ['CF-IPCountry' => 'US'])->assertSee('"region":"optout"', false);
        $this->get('/', ['CF-IPCountry' => 'XX'])->assertSee('"region":"optin"', false);
        $this->get('/')->assertSee('"region":null', false);

        $this->set('consent_mode', 'optin');
        $this->get('/', ['CF-IPCountry' => 'US'])->assertSee('"region":"optin"', false);
    }

    public function test_global_privacy_control_header_is_passed_on(): void
    {
        $this->get('/', ['Sec-GPC' => '1'])->assertSee('"gpc":true', false);
    }

    public function test_a_choice_is_logged(): void
    {
        $id = (string) Str::uuid();

        $this->postJson('/consent', [
            'id' => $id,
            'version' => 1,
            'method' => 'custom',
            'region' => 'optin',
            'choices' => ['functional' => true, 'analytics' => false, 'advertising' => false],
        ], ['CF-IPCountry' => 'FR', 'Sec-GPC' => '1'])->assertNoContent();

        $log = ConsentLog::where('consent_id', $id)->firstOrFail();
        $this->assertSame(['functional' => true, 'analytics' => false, 'advertising' => false], $log->choices);
        $this->assertSame('FR', $log->country);
        $this->assertTrue($log->gpc);
        $this->assertSame(64, strlen($log->ip_hash));
    }

    public function test_a_bad_choice_is_rejected(): void
    {
        $this->postJson('/consent', ['id' => 'nope', 'method' => 'everything'])->assertStatus(422);
        $this->assertSame(0, ConsentLog::count());
    }

    public function test_legal_page_reload_only_touches_existing_named_pages(): void
    {
        Page::query()->whereIn('slug', ['cookie-policy', 'privacy-policy', 'terms-of-service'])->delete();
        $this->artisan('pages:load-legal', ['--only' => 'cookie-policy', '--existing' => true])->assertSuccessful();
        $this->assertFalse(Page::where('slug', 'cookie-policy')->exists());

        $this->artisan('pages:load-legal', ['--only' => 'cookie-policy'])->assertSuccessful();
        $page = Page::where('slug', 'cookie-policy')->firstOrFail();
        $this->assertStringContainsString('Global Privacy Control', (string) $page->body);
        $this->assertFalse(Page::where('slug', 'terms-of-service')->exists());
    }
}
