<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\AdZone;
use App\Models\MenuItem;
use App\Models\NotificationTemplate;
use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Support\BannerPromote;
use App\Support\Settings;
use Illuminate\Database\Seeder;

/**
 * Everything a brand-new site needs: ad zones, default settings, payment gateways (off),
 * notification templates and starter policy pages.
 *
 * Safe to run again on an existing site: it only adds what is missing and never
 * overwrites anything an admin has changed.
 */
class DefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $this->adZones();
        $this->settings();
        $this->bannerPromoteAds();
        $this->gateways();
        $this->templates();
        $this->pages();
        $this->menus();
    }

    /** Ad slots the dark, ad-heavy theme renders. Width/height are the standard IAB sizes. */
    private function adZones(): void
    {
        $zones = [
            ['header_leaderboard', 'Header leaderboard', 'Top of every page, desktop', 728, 90],
            ['header_mobile', 'Header mobile banner', 'Top of every page, phones', 320, 50],
            ['home_between_sections', 'Homepage between sections', 'Between homepage item rows', 728, 90],
            ['category_top', 'Category page top', 'Above the item grid on category and search pages', 728, 90],
            ['sidebar_top', 'Sidebar top', 'First sidebar slot on every page', 300, 250],
            ['sidebar_middle', 'Sidebar skyscraper', 'Tall sidebar slot', 300, 600],
            ['sidebar_bottom', 'Sidebar bottom', 'Last sidebar slot', 300, 250],
            ['item_above_details', 'Item page above details', 'Above the item description', 728, 90],
            ['item_in_description', 'Item page in description', 'Inside the item description', 300, 250],
            ['item_below_download', 'Item page below download button', 'Right under the download button', 336, 280],
            ['download_countdown_top', 'Download page top', 'Top of the countdown page', 728, 90],
            ['download_countdown_main', 'Download page main', 'Beside the countdown timer', 336, 280],
            ['download_countdown_bottom', 'Download page bottom', 'Under the countdown timer', 728, 90],
            ['download_side_left', 'Download page left column', 'Left of the timer (Studio theme), desktop', 300, 250],
            ['download_side_left_2', 'Download page left column 2', 'Second ad left of the timer (Studio theme), desktop', 300, 250],
            ['download_rail', 'Download page side rail', 'Tall ad that stays in view beside the timer (Studio, Graphite)', 300, 600],
            ['download_below_button', 'Download page under button', 'Under the download button (Studio, Graphite)', 336, 280],
            ['download_below_button_2', 'Download page under button 2', 'Second ad under the download button (Graphite), desktop', 336, 280],
            ['download_grid_3', 'Download page sponsor row', 'Third ad in the row of sponsors (Sage) and the ad column (Aubergine)', 300, 250],
            ['blog_in_article', 'Blog in-article', 'Inside blog posts', 336, 280],
            ['footer_leaderboard', 'Footer leaderboard', 'Above the footer', 728, 90],
            ['sticky_mobile_footer', 'Sticky mobile footer', 'Pinned to the bottom on phones', 320, 50],
        ];

        foreach ($zones as [$key, $name, $description, $w, $h]) {
            AdZone::firstOrCreate(['key' => $key], [
                'name' => $name,
                'description' => $description,
                'width' => $w,
                'height' => $h,
            ]);
        }
    }

    /**
     * New sites start with a BannerPromote ad in every zone, sized to fit it.
     * Runs once per site (remembered in settings), so ads an admin removes stay removed.
     */
    private function bannerPromoteAds(): void
    {
        $settings = app(Settings::class);
        // Zones already given their starter ad. Sites set up before this list existed had every
        // zone of the time filled at once (the old 'bannerpromote_seeded' flag).
        $done = $settings->get('bannerpromote_seeded_zones')
            ?? ($settings->get('bannerpromote_seeded') ? BannerPromote::FIRST_ZONES : []);

        foreach (AdZone::all() as $zone) {
            [$spot, $mobileSpot] = BannerPromote::ZONE_SPOTS[$zone->key] ?? [null, null];
            if (! $spot || in_array($zone->key, $done, true)) {
                continue;
            }
            $done[] = $zone->key;
            if ($zone->ads()->exists()) {
                continue;
            }
            $zone->ads()->create([
                'name' => 'BannerPromote: '.$zone->name,
                'type' => Ad::TYPE_BANNERPROMOTE,
                'spot' => $spot,
                'mobile_spot' => $mobileSpot,
            ]);
        }

        $settings->set('bannerpromote_seeded_zones', array_values(array_unique($done)), 'system');
    }

    private function settings(): void
    {
        $defaults = [
            'general' => [
                'site_name' => config('app.name', 'Downloads'),
                'site_tagline' => 'Free downloads, updated daily',
                'site_url' => config('app.url'),
                'site_email' => null,
                'timezone' => 'America/Los_Angeles',
                'items_per_page' => 24,
                'registration_enabled' => true,
                'maintenance_message' => 'We are making improvements and will be back shortly.',
            ],
            'branding' => [
                'logo' => null,
                'logo_dark' => null,
                'favicon' => null,
                'site_theme' => 'midnight', // App\Support\Themes: midnight, studio, graphite
                'theme' => 'dark', // Midnight's color mode: dark, light, auto
                'primary_color' => '#22c55e',
                'accent_color' => '#f59e0b',
                'footer_text' => null,
                'social_links' => [],
            ],
            'seo' => [
                'seo_home_title' => null,
                'seo_home_description' => null,
                'seo_title_suffix' => null, // e.g. " | Site Name"; empty = site name
                'og_image' => null,
                'google_analytics_id' => null,
                'google_site_verification' => null,
                'bing_site_verification' => null,
                'indexnow_key' => bin2hex(random_bytes(16)),
                'robots_txt_extra' => null,
                'search_engines_blocked' => false,
            ],
            'ads' => [
                'ads_enabled' => true,
                'bannerpromote_script_url' => BannerPromote::DEFAULT_SCRIPT,
                'countdown_enabled' => true,
                'countdown_seconds' => 10,
                // Free maker tools (/tools): downloads a day and the wait before each one
                'tools_guest_daily_limit' => 5,
                'tools_account_daily_limit' => 50,
                'tools_guest_wait' => 15,
                'tools_account_wait' => 5,
                'content_protection' => true,
                'content_protection_message' => 'This function has been disabled on this website.',
                'adsense_publisher_id' => null,
                'ads_txt' => null,
                'consent_banner_enabled' => true, // replaced by consent_manager
                'consent_manager' => 'builtin', // builtin (App\Support\Consent), external (consent_cmp_code), off
                'consent_mode' => 'regional', // regional: opt-in in EEA/UK/CH, opt-out elsewhere; optin: everywhere
                'consent_optin_countries' => null,
                'consent_cmp_code' => null, // another CMP's snippet, or tag code that waits for consent
                'consent_cmp_code_consent' => 'auto',
            ],
            'community' => [
                'reviews_enabled' => true,
                'reviews_require_approval' => true,
                'comments_enabled' => true,
                'comments_require_approval' => true,
            ],
            'integrations' => [
                'captcha_provider' => 'turnstile', // turnstile, recaptcha, none
                'captcha_site_key' => null,
                'live_chat_code' => null,
                'live_chat_code_consent' => 'auto',
                'head_code' => null,
                'head_code_consent' => 'auto',
                'body_end_code' => null,
                'body_end_code_consent' => 'auto',
                'custom_css' => null,
                'google_login_enabled' => false,
                'google_client_id' => null,
            ],
            'notifications' => [
                'mail_from_name' => null,
                'mail_from_address' => null,
                'admin_notify_email' => null,
                'sms_provider' => null,
                'sms_from' => null,
                'admin_notify_phone' => null,
            ],
            'payments' => [
                'memberships_enabled' => false,
                'currency' => 'USD',
            ],
        ];

        $settings = app(Settings::class);
        $existing = Setting::pluck('key')->flip();

        foreach ($defaults as $group => $values) {
            foreach ($values as $key => $value) {
                if (! $existing->has($key)) {
                    $settings->set($key, $value, $group);
                }
            }
        }

        // Secret keys are stored encrypted.
        foreach (['captcha_secret_key', 'sms_api_key', 'google_client_secret'] as $key) {
            if (! $existing->has($key)) {
                $settings->set($key, null, 'integrations', encrypted: true);
            }
        }
    }

    /** Built in on every site, switched off until memberships launch. */
    private function gateways(): void
    {
        $gateways = [
            ['stripe', 'Stripe (cards, Apple Pay, Google Pay)', ['publishable_key' => null, 'secret_key' => null, 'webhook_secret' => null]],
            ['paypal', 'PayPal', ['client_id' => null, 'client_secret' => null, 'webhook_id' => null]],
            ['nowpayments', 'Crypto (NOWPayments)', ['api_key' => null, 'ipn_secret' => null]],
        ];

        foreach ($gateways as $i => [$code, $name, $credentials]) {
            PaymentGateway::firstOrCreate(['code' => $code], [
                'name' => $name,
                'is_enabled' => false,
                'mode' => 'test',
                'credentials' => $credentials,
                'currencies' => ['USD'],
                'sort_order' => $i,
            ]);
        }
    }

    private function templates(): void
    {
        $templates = [
            ['welcome', 'Welcome email', 'Welcome to {{site_name}}', "Hi {{name}},\n\nThanks for joining {{site_name}}. Save your favorite downloads and get updates when they change.\n\n{{site_url}}", ['name', 'site_name', 'site_url']],
            ['ticket_reply', 'Support ticket reply', 'Re: {{subject}}', "Hi {{name}},\n\nWe replied to your support ticket \"{{subject}}\":\n\n{{message}}\n\nView it here: {{ticket_url}}", ['name', 'subject', 'message', 'ticket_url']],
            ['admin_new_ticket', 'Admin: new support ticket', 'New ticket: {{subject}}', "{{name}} opened a ticket:\n\n{{message}}\n\n{{ticket_url}}", ['name', 'subject', 'message', 'ticket_url']],
            ['admin_new_report', 'Admin: new report', 'New {{type}} report on {{item_title}}', "A visitor reported \"{{item_title}}\" ({{type}}):\n\n{{message}}\n\n{{admin_url}}", ['type', 'item_title', 'message', 'admin_url']],
            ['admin_contact_message', 'Admin: contact form message', 'Contact form: {{subject}}', "From {{name}} <{{email}}>:\n\n{{message}}", ['name', 'email', 'subject', 'message']],
            ['admin_broken_links', 'Admin: broken links found', '{{count}} broken download links', "The nightly link check flagged {{count}} links as broken.\n\n{{admin_url}}", ['count', 'admin_url']],
            ['admin_infected_file', 'Admin: infected upload removed', 'Virus found in a file for {{item_title}}', "The virus scan found {{virus}} in {{file}} for \"{{item_title}}\". The file was deleted and the download link switched off.\n\n{{admin_url}}", ['item_title', 'file', 'virus', 'admin_url']],
            ['subscription_started', 'Membership started', 'Your {{plan}} membership is active', "Hi {{name}},\n\nYour {{plan}} membership is active. Enjoy ad-free downloads.\n\nNext billing date: {{renews_at}}", ['name', 'plan', 'renews_at']],
            ['subscription_canceled', 'Membership canceled', 'Your {{plan}} membership was canceled', "Hi {{name}},\n\nYour {{plan}} membership was canceled. Member perks stay on until {{ends_at}}.", ['name', 'plan', 'ends_at']],
            ['payment_receipt', 'Payment receipt', 'Receipt for {{amount}}', "Hi {{name}},\n\nWe received your payment of {{amount}} for {{plan}} on {{date}}.\n\nReference: {{reference}}", ['name', 'amount', 'plan', 'date', 'reference']],
        ];

        $sms = [
            'admin_new_ticket' => '{{site_name}}: new support ticket "{{subject}}" from {{name}}',
            'admin_new_report' => '{{site_name}}: new {{type}} report on {{item_title}}',
            'admin_broken_links' => '{{site_name}}: {{count}} download links just broke',
            'admin_infected_file' => '{{site_name}}: virus found and removed in a file for {{item_title}}',
            'admin_contact_message' => '{{site_name}}: contact message from {{name}}',
        ];

        foreach ($templates as [$key, $name, $subject, $body, $vars]) {
            $template = NotificationTemplate::firstOrCreate(['key' => $key], [
                'name' => $name,
                'subject' => $subject,
                'email_body' => $body,
                'variables' => $vars,
                'sms_body' => $sms[$key] ?? null,
            ]);
            // Existing sites get the SMS text once, without touching anything an admin wrote.
            if (isset($sms[$key]) && $template->sms_body === null) {
                $template->update(['sms_body' => $sms[$key]]);
            }
        }
    }

    /** Starter policy pages. Admins should review and edit these for each site. */
    private function pages(): void
    {
        $pages = [
            ['About Us', 'about', 'page', '<p>Tell visitors what this site offers and who runs it.</p>'],
            ['Privacy Policy', 'privacy-policy', 'policy', '<p>Describe what data the site collects (accounts, cookies, analytics, advertising) and how visitors can contact you or delete their data.</p>'],
            ['Terms of Service', 'terms-of-service', 'policy', '<p>Set the rules for using the site and its downloads.</p>'],
            ['DMCA Policy', 'dmca', 'policy', '<p>Explain how copyright owners can send a takedown notice, which details to include, and your designated agent contact. Notices can also be sent through the Report button on any item.</p>'],
            ['Cookie Policy', 'cookie-policy', 'policy', '<p>List the cookies used for sign-in, analytics and advertising, and how visitors can change their consent.</p>'],
        ];

        foreach ($pages as $i => [$title, $slug, $type, $body]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'type' => $type,
                'body' => $body,
                'show_in_footer' => true,
                'sort_order' => $i,
            ]);
        }
    }

    private function menus(): void
    {
        if (MenuItem::exists()) {
            return;
        }

        foreach ([['Home', '/'], ['Categories', '/categories'], ['Popular', '/popular'], ['New', '/latest'], ['Tools', '/tools'], ['Blog', '/blog']] as $i => [$label, $url]) {
            MenuItem::create(['menu' => 'header', 'label' => $label, 'url' => $url, 'sort_order' => $i]);
        }
        MenuItem::create(['menu' => 'footer', 'label' => 'Contact', 'url' => '/contact', 'sort_order' => 0]);
    }
}
