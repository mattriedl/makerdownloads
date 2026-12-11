<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\AdminOnly;
use App\Models\ActivityLog;
use App\Support\Settings;
use App\Support\Themes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Everything that makes one site different from the others: name, branding, SEO defaults,
 * ad and countdown options, integrations. Values live in this site's own `settings` table.
 */
class SiteSettings extends Page
{
    use AdminOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'settings';

    /** Which group each field belongs to, and which are stored encrypted. */
    private const FIELDS = [
        'general' => ['site_name', 'site_tagline', 'site_url', 'site_email', 'timezone', 'items_per_page', 'registration_enabled', 'maintenance_message'],
        'branding' => ['logo', 'logo_dark', 'favicon', 'site_theme', 'theme', 'primary_color', 'accent_color', 'footer_text', 'social_links'],
        'seo' => ['seo_home_title', 'seo_home_description', 'seo_title_suffix', 'og_image', 'google_analytics_id', 'google_site_verification', 'bing_site_verification', 'robots_txt_extra', 'search_engines_blocked'],
        'ads' => ['ads_enabled', 'bannerpromote_script_url', 'countdown_enabled', 'countdown_seconds', 'content_protection', 'content_protection_message', 'adsense_publisher_id', 'ads_txt', 'consent_manager', 'consent_mode', 'consent_optin_countries', 'consent_cmp_code', 'consent_cmp_code_consent'],
        'community' => ['reviews_enabled', 'reviews_require_approval', 'comments_enabled', 'comments_require_approval'],
        'integrations' => ['google_login_enabled', 'google_client_id', 'google_client_secret', 'captcha_provider', 'captcha_site_key', 'captcha_secret_key', 'live_chat_code', 'live_chat_code_consent', 'head_code', 'head_code_consent', 'body_end_code', 'body_end_code_consent', 'custom_css'],
        'notifications' => ['mail_from_name', 'mail_from_address', 'admin_notify_email', 'sms_provider', 'sms_api_key', 'sms_from', 'admin_notify_phone'],
        'payments' => ['memberships_enabled', 'currency'],
    ];

    private const ENCRYPTED = ['captcha_secret_key', 'sms_api_key', 'google_client_secret'];

    public ?array $data = [];

    public function mount(Settings $settings): void
    {
        $values = [];
        foreach (self::FIELDS as $keys) {
            foreach ($keys as $key) {
                $values[$key] = $settings->get($key);
            }
        }
        // Secrets are never sent to the browser; a blank field keeps the saved value.
        foreach (self::ENCRYPTED as $key) {
            $values[$key] = null;
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('settings')->persistTabInQueryString()->tabs([
                Tab::make('General')->icon(Heroicon::OutlinedHome)->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('site_name')->required()->maxLength(60),
                        TextInput::make('site_tagline')->maxLength(120),
                        TextInput::make('site_url')->label('Site URL')->url()->required(),
                        TextInput::make('site_email')->label('Public contact email')->email(),
                        Select::make('timezone')->searchable()->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list())),
                        TextInput::make('items_per_page')->numeric()->minValue(6)->maxValue(100),
                        Toggle::make('registration_enabled')->label('Allow new accounts'),
                        Textarea::make('maintenance_message')->rows(2)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Branding')->icon(Heroicon::OutlinedSwatch)->schema([
                    Section::make('Theme')
                        ->description('The look of the whole public site. Try one first: open the site with ?preview_theme=studio (or graphite, midnight) while signed in as staff.')
                        ->schema([
                            Radio::make('site_theme')->label('Site theme')->required()->live()
                                ->options(Themes::options())->descriptions(Themes::descriptions()),
                            Actions::make(collect(Themes::ALL)->keys()->map(fn ($key) => Action::make('preview_'.$key)
                                ->label('Preview '.Themes::ALL[$key]['name'])->link()->icon(Heroicon::OutlinedEye)
                                ->url(fn () => route('home', ['preview_theme' => $key]), shouldOpenInNewTab: true))->all()),
                        ]),
                    Section::make()->columns(3)->schema([
                        FileUpload::make('logo')->image()->disk('public')->directory('branding')->maxSize(2048),
                        FileUpload::make('logo_dark')->label('Logo for dark backgrounds')->image()->disk('public')->directory('branding')->maxSize(2048),
                        FileUpload::make('favicon')->image()->disk('public')->directory('branding')->maxSize(512),
                        ToggleButtons::make('theme')->label('Color mode')->inline()->options(['dark' => 'Dark', 'light' => 'Light', 'auto' => 'Match visitor'])->required()
                            ->visible(fn (Get $get) => $get('site_theme') === 'midnight')->helperText('Midnight theme only.'),
                        ColorPicker::make('primary_color')->label('Brand color')->required()
                            ->visible(fn (Get $get) => $get('site_theme') === 'midnight')->helperText('Midnight theme only; Studio and Graphite use their own.'),
                        ColorPicker::make('accent_color')->required(),
                        Textarea::make('footer_text')->rows(2)->columnSpanFull(),
                        KeyValue::make('social_links')->keyLabel('Network')->valueLabel('URL')
                            ->keyPlaceholder('facebook')->valuePlaceholder('https://...')->columnSpanFull(),
                    ]),
                ]),
                Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make('Homepage listing')->columns(2)->schema([
                        TextInput::make('seo_home_title')->label('Homepage SEO title')->maxLength(70)
                            ->helperText('Under 70 characters, no years.'),
                        TextInput::make('seo_title_suffix')->label('Title suffix')->placeholder(' | Site name')
                            ->helperText('Added to every page title. Blank uses " | site name".'),
                        Textarea::make('seo_home_description')->label('Homepage meta description')->rows(2)->maxLength(160)
                            ->helperText('150-160 characters.')->columnSpanFull(),
                        FileUpload::make('og_image')->label('Default social share image')->image()->disk('public')->directory('branding')
                            ->helperText('1200×630 works best.'),
                    ]),
                    Section::make('Search engines and analytics')->columns(3)->schema([
                        Toggle::make('search_engines_blocked')->label('Hide this site from search engines')
                            ->helperText('For test and staging sites: every page is marked noindex, robots.txt blocks all crawlers and no IndexNow pings are sent. Turn off when the site goes live.')
                            ->columnSpanFull(),
                        TextInput::make('google_analytics_id')->label('Google Analytics ID')->placeholder('G-XXXXXXX'),
                        TextInput::make('google_site_verification')->label('Google Search Console code'),
                        TextInput::make('bing_site_verification')->label('Bing Webmaster code'),
                        Textarea::make('robots_txt_extra')->label('Extra robots.txt rules')->rows(3)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Ads & downloads')->icon(Heroicon::OutlinedMegaphone)->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('ads_enabled')->label('Show ads on the site'),
                        Toggle::make('countdown_enabled')->label('Show a countdown page before each download')->live(),
                        TextInput::make('countdown_seconds')->numeric()->minValue(0)->maxValue(60)->suffix('seconds')
                            ->visible(fn (Get $get) => $get('countdown_enabled')),
                        Toggle::make('content_protection')->label('Block right-click, image dragging and view-source shortcuts')
                            ->helperText('A deterrent for casual visitors; staff are never blocked (open the site with ?preview_protection=1 to try it). Downloads are protected by the server either way.')
                            ->live()->columnSpanFull(),
                        TextInput::make('content_protection_message')->label('Message shown when a blocked action is tried')
                            ->maxLength(160)->visible(fn (Get $get) => $get('content_protection'))->columnSpanFull(),
                        TextInput::make('bannerpromote_script_url')->label('BannerPromote script URL')->url()
                            ->helperText('Loaded once on pages that show BannerPromote ads. Change only if BannerPromote gives you a new address.'),
                        TextInput::make('adsense_publisher_id')->label('AdSense publisher ID')->placeholder('pub-0000000000000000'),
                        Textarea::make('ads_txt')->label('ads.txt')->rows(4)->columnSpanFull()
                            ->helperText('Served at /ads.txt. AdSense needs a line like: google.com, pub-XXXX, DIRECT, f08c47fec0942fa0'),
                    ]),
                    Section::make('Cookie consent')->columns(2)
                        ->description('The built-in banner asks visitors before optional cookies are used and holds back analytics, ad and embed code until they agree. The cookie and privacy policy pages describe it.')
                        ->schema([
                            Select::make('consent_manager')->label('Consent manager')->live()->options([
                                'builtin' => 'Built-in cookie banner (recommended)',
                                'external' => 'Another consent tool, pasted below',
                                'off' => 'Off (no banner)',
                            ])->selectablePlaceholder(false),
                            Select::make('consent_mode')->label('Ask before optional cookies')->options([
                                'regional' => 'In the EU, EEA, UK and Switzerland; elsewhere visitors can opt out',
                                'optin' => 'Everywhere',
                            ])->selectablePlaceholder(false)->visible(fn (Get $get) => $get('consent_manager') === 'builtin'),
                            TextInput::make('consent_optin_countries')->label('Also ask first in these countries')
                                ->placeholder('e.g. BR, CA')->helperText('Two-letter country codes, separated by commas.')
                                ->visible(fn (Get $get) => $get('consent_manager') === 'builtin' && $get('consent_mode') !== 'optin'),
                            Textarea::make('consent_cmp_code')->label('Consent tool or tag code')->rows(4)->columnSpanFull()
                                ->helperText('With another consent tool, paste its snippet here (AdSense needs a Google-certified one for EU, UK and Swiss visitors). With the built-in banner, code here waits for consent like the custom code fields.'),
                            self::consentSelect('consent_cmp_code_consent')->visible(fn (Get $get) => $get('consent_manager') === 'builtin'),
                        ]),
                ]),
                Tab::make('Reviews & comments')->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('reviews_enabled')->label('Allow reviews'),
                        Toggle::make('reviews_require_approval')->label('Hold reviews for approval'),
                        Toggle::make('comments_enabled')->label('Allow comments'),
                        Toggle::make('comments_require_approval')->label('Hold comments for approval'),
                    ]),
                ]),
                Tab::make('Integrations')->icon(Heroicon::OutlinedPuzzlePiece)->schema([
                    Section::make('Sign in with Google')->columns(3)
                        ->description(fn () => 'Create an OAuth client in Google Cloud Console and add this redirect URL: '.url('/auth/google/callback'))
                        ->schema([
                            Toggle::make('google_login_enabled')->label('Show "Continue with Google"')->columnSpanFull(),
                            TextInput::make('google_client_id')->label('Client ID')->columnSpan(2),
                            TextInput::make('google_client_secret')->label('Client secret')->password()->revealable()
                                ->placeholder(fn () => setting('google_client_secret') ? 'Saved (leave blank to keep)' : null),
                        ]),
                    Section::make('Spam protection')->columns(3)->schema([
                        Select::make('captcha_provider')->options(['turnstile' => 'Cloudflare Turnstile', 'recaptcha' => 'Google reCAPTCHA', 'none' => 'None']),
                        TextInput::make('captcha_site_key'),
                        TextInput::make('captcha_secret_key')->password()->revealable()
                            ->placeholder(fn () => setting('captcha_secret_key') ? 'Saved (leave blank to keep)' : null),
                    ]),
                    Section::make('Custom code')->schema([
                        Textarea::make('live_chat_code')->label('Live chat widget code')->rows(3),
                        self::consentSelect('live_chat_code_consent'),
                        Textarea::make('head_code')->label('Code in <head>')->rows(3),
                        self::consentSelect('head_code_consent'),
                        Textarea::make('body_end_code')->label('Code before </body>')->rows(3),
                        self::consentSelect('body_end_code_consent'),
                        Textarea::make('custom_css')->label('Custom CSS')->rows(5),
                    ]),
                ]),
                Tab::make('Email & SMS')->icon(Heroicon::OutlinedEnvelope)->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('mail_from_name')->label('Send emails as (name)'),
                        TextInput::make('mail_from_address')->label('Send emails from')->email(),
                        TextInput::make('admin_notify_email')->label('Send admin alerts to')->email()
                            ->helperText('New tickets, reports, contact messages and broken links.'),
                        Select::make('sms_provider')->label('Text message alerts')->placeholder('Off')->options(['twilio' => 'Twilio'])->live(),
                        TextInput::make('admin_notify_phone')->label('Text admin alerts to')->tel()->placeholder('+15035551234')
                            ->helperText('Turn on SMS for each alert in System → Email templates.'),
                        TextInput::make('sms_from')->label('Send texts from (Twilio number)')->tel()->placeholder('+15035550000'),
                        TextInput::make('sms_api_key')->label('Twilio Account SID and Auth Token')->password()->revealable()
                            ->helperText('Enter as AccountSID:AuthToken')
                            ->placeholder(fn () => setting('sms_api_key') ? 'Saved (leave blank to keep)' : null),
                    ]),
                ]),
                Tab::make('Memberships')->icon(Heroicon::OutlinedCreditCard)->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('memberships_enabled')->label('Offer paid memberships')
                            ->helperText('Shows plans and checkout on the site. Set up plans and a payment gateway first.'),
                        TextInput::make('currency')->maxLength(3),
                    ]),
                ]),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(Settings $settings): void
    {
        $data = $this->form->getState();
        $changed = [];

        foreach (self::FIELDS as $group => $keys) {
            foreach ($keys as $key) {
                $value = $data[$key] ?? null;
                $encrypted = in_array($key, self::ENCRYPTED, true);

                if ($encrypted && blank($value)) {
                    continue; // keep the saved secret
                }
                if ($key === 'site_url' && is_string($value)) {
                    $value = rtrim($value, '/');
                }
                if (! $encrypted && $settings->get($key) === $value) {
                    continue;
                }

                $settings->set($key, $value, $group, $encrypted);
                $changed[$key] = $encrypted ? '(secret changed)' : Str::limit(is_scalar($value) ? (string) $value : json_encode($value), 100);
            }
        }

        if ($changed) {
            ActivityLog::record('settings', null, ['label' => 'Site settings', 'changes' => $changed]);
        }

        Notification::make()->success()->title($changed ? 'Settings saved' : 'Nothing changed')->send();
    }

    /** "Which cookie category does this code belong to?" for a custom code field. */
    private static function consentSelect(string $name): Select
    {
        return Select::make($name)->label('Runs after the visitor allows')->options([
            'auto' => 'Detect from the code (Google Analytics/Tag Manager = analytics, ad networks = advertising)',
            'analytics' => 'Analytics cookies',
            'advertising' => 'Advertising cookies',
            'functional' => 'Functional cookies',
            'necessary' => 'Always run (strictly necessary only)',
        ])->default('auto')->selectablePlaceholder(false)
            ->helperText('Applies when the built-in cookie banner is on.');
    }
}
