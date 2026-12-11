<?php

namespace Tests\Feature;

use App\Support\Settings;
use App\Support\Themes;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
    }

    private function set(string $key, mixed $value): void
    {
        app(Settings::class)->set($key, $value, 'branding');
    }

    public function test_every_theme_bundles_its_own_logo_and_icons(): void
    {
        foreach (array_keys(Themes::ALL) as $theme) {
            foreach (['logo.svg', 'favicon.svg', 'favicon-32.png', 'apple-touch-icon.png', 'icon-512.png'] as $file) {
                $this->assertFileExists(public_path("branding/$theme/$file"));
            }
        }
    }

    public function test_each_theme_shows_its_own_logo_favicon_and_home_screen_icon(): void
    {
        foreach (array_keys(Themes::ALL) as $theme) {
            $this->set('site_theme', $theme);
            $html = $this->get('/')->assertOk()->getContent();

            $this->assertStringContainsString("branding/$theme/logo", $html, $theme);
            $this->assertStringContainsString("branding/$theme/favicon.svg", $html, $theme);
            $this->assertStringContainsString("branding/$theme/apple-touch-icon.png", $html, $theme);
            $this->assertStringContainsString("branding/$theme/icon-512.png", $html, $theme); // organization logo for search engines
            foreach (array_diff(array_keys(Themes::ALL), [$theme]) as $other) {
                $this->assertStringNotContainsString("branding/$other/", $html, "$theme shows $other");
            }
        }
    }

    public function test_midnight_picks_the_logo_for_its_color_mode(): void
    {
        $this->set('site_theme', 'midnight');

        $this->set('theme', 'dark');
        $this->get('/')->assertSee('branding/midnight/logo-dark.svg', false)->assertDontSee('branding/midnight/logo.svg', false);

        $this->set('theme', 'light');
        $this->get('/')->assertSee('branding/midnight/logo.svg', false)->assertDontSee('branding/midnight/logo-dark.svg', false);

        $this->set('theme', 'auto');
        $this->get('/')->assertSee('branding/midnight/logo.svg" alt', false)->assertSee('branding/midnight/logo-dark.svg" alt', false);
    }

    public function test_an_uploaded_logo_and_favicon_still_win(): void
    {
        $this->set('site_theme', 'sage');
        $this->set('logo', 'branding/uploaded-logo.png');
        $this->set('favicon', 'branding/uploaded-icon.png');

        $this->get('/')->assertOk()
            ->assertSee('storage/branding/uploaded-logo.png', false)
            ->assertSee('storage/branding/uploaded-icon.png', false)
            ->assertDontSee('branding/sage/logo.svg', false)
            ->assertDontSee('branding/sage/favicon.svg', false);
    }
}
