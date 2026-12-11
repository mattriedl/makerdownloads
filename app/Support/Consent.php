<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The site's own cookie consent manager (setting "consent_manager" = builtin).
 *
 * Anything that isn't strictly necessary is printed inert, as <script type="text/plain"
 * data-consent="analytics">, and resources/js/consent.js turns it on once the visitor's
 * choice allows that category. Google tags also get Consent Mode v2 signals.
 *
 * Where consent comes first (EEA, UK, Switzerland by default, or everywhere with
 * consent_mode = optin) nothing optional runs until the visitor accepts. Elsewhere optional
 * cookies run until the visitor opts out, and a Global Privacy Control signal opts them out
 * of advertising (the US state "do not sell or share" rule).
 */
class Consent
{
    /** Bump when the categories or what they cover change, so everyone is asked again. */
    public const VERSION = 1;

    public const COOKIE = 'site_consent';

    /** Days a saved choice lasts before the visitor is asked again. */
    public const DAYS = 182;

    /** Optional categories, in the order the settings panel shows them. Necessary is always on. */
    public const CATEGORIES = [
        'functional' => [
            'label' => 'Functional',
            'description' => 'Extras such as embedded videos and live chat, which may set cookies from the services that provide them.',
        ],
        'analytics' => [
            'label' => 'Analytics',
            'description' => 'Google Analytics and Google Tag Manager count visits and show us which pages are useful. They set cookies such as _ga.',
        ],
        'advertising' => [
            'label' => 'Advertising',
            'description' => 'Ad partners may use cookies to show and measure ads, limit repeats and prevent fraud. Turning this off is how you opt out of the "sale" or "sharing" of your information.',
        ],
    ];

    /** EEA + UK + Switzerland: consent before any optional cookie (GDPR / ePrivacy). */
    public const OPTIN_COUNTRIES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU',
        'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'GB', 'CH',
    ];

    /** Where admin custom code goes when it isn't recognised: setting key => category. */
    private const CODE_FALLBACK = [
        'consent_cmp_code' => 'analytics',
        'head_code' => 'analytics',
        'body_end_code' => 'analytics',
        'live_chat_code' => 'functional',
    ];

    /** Recognised services in pasted code: pattern => category (first match wins). */
    private const KNOWN = [
        '~googlesyndication|doubleclick|adsbygoogle|googleadservices|facebook\.net|fbq\(|connect\.facebook|ads-twitter|snap\.licdn|bat\.bing|taboola|outbrain|criteo|amazon-adsystem|tiktok\.com/i18n/pixel~i' => 'advertising',
        '~googletagmanager|google-analytics|gtag\(|clarity\.ms|hotjar|plausible|umami|matomo|segment\.com|mixpanel|heap(analytics)?\.|statcounter~i' => 'analytics',
        '~tawk\.to|crisp\.chat|intercom|livechatinc|zopim|zendesk|tidio|youtube|vimeo|disqus~i' => 'functional',
    ];

    public static function enabled(): bool
    {
        return setting('consent_manager', 'builtin') === 'builtin';
    }

    /**
     * Which rule applies to this visitor: "optin", "optout", or null when we can't tell from
     * the request (no Cloudflare country header), in which case the browser decides from its
     * time zone.
     */
    public static function region(?Request $request = null): ?string
    {
        if (setting('consent_mode', 'regional') === 'optin') {
            return 'optin';
        }

        $country = strtoupper((string) ($request ?? request())->header('CF-IPCountry'));
        if ($country === '') {
            return null;
        }
        // XX = unknown, T1 = Tor: assume the stricter rule.
        if (in_array($country, ['XX', 'T1'], true)) {
            return 'optin';
        }

        return in_array($country, self::optinCountries(), true) ? 'optin' : 'optout';
    }

    /** @return list<string> */
    public static function optinCountries(): array
    {
        $extra = collect(preg_split('/[\s,]+/', strtoupper((string) setting('consent_optin_countries', ''))))
            ->filter(fn ($c) => preg_match('/^[A-Z]{2}$/', $c));

        return array_values(array_unique([...self::OPTIN_COUNTRIES, ...$extra]));
    }

    /** Settings handed to resources/js/consent.js. */
    public static function config(?Request $request = null): array
    {
        $request ??= request();

        return [
            'version' => self::VERSION,
            'cookie' => self::COOKIE,
            'days' => self::DAYS,
            'region' => self::region($request),
            'gpc' => $request->header('Sec-GPC') === '1',
            'log' => route('consent.store'),
            'categories' => array_keys(self::CATEGORIES),
        ];
    }

    /**
     * Admin-pasted code (settings like head_code) made consent-aware. With the built-in
     * manager off it is printed exactly as entered.
     */
    public static function code(?string $key): string
    {
        $html = (string) setting($key);
        if (trim($html) === '') {
            return '';
        }
        if (! self::enabled()) {
            return $html;
        }

        $chosen = (string) setting($key.'_consent', 'auto');
        $category = isset(self::CATEGORIES[$chosen]) || $chosen === 'necessary'
            ? $chosen
            : self::detect($html, self::CODE_FALLBACK[$key] ?? 'analytics');

        return self::gate($html, $category);
    }

    /** The category recognised services in the code belong to, else the fallback. */
    public static function detect(string $html, string $fallback = 'analytics'): string
    {
        foreach (self::KNOWN as $pattern => $category) {
            if (preg_match($pattern, $html)) {
                return $category;
            }
        }

        return $fallback;
    }

    /**
     * Make the scripts and iframes in a piece of HTML wait for consent. Structured data
     * (application/ld+json) and other non-executable script types are left alone.
     */
    public static function gate(string $html, string $category): string
    {
        if ($category === 'necessary' || ! self::enabled()) {
            return $html;
        }
        $cat = e($category);

        $html = preg_replace_callback('~<script\b([^>]*)>~i', function ($m) use ($cat) {
            $attrs = $m[1];
            if (preg_match('~\btype\s*=\s*(["\']?)([^"\'\s>]+)\1~i', $attrs, $t)) {
                $type = strtolower($t[2]);
                $executable = in_array($type, ['text/javascript', 'application/javascript', 'module', 'text/ecmascript'], true);
                if (! $executable) {
                    return $m[0];
                }
                $attrs = str_replace($t[0], 'data-type="'.e($type).'"', $attrs);
            }
            // src becomes data-src so the browser doesn't fetch it early.
            $attrs = preg_replace('~(?<![\w-])src\s*=~i', 'data-src=', $attrs);

            return '<script type="text/plain" data-consent="'.$cat.'"'.$attrs.'>';
        }, $html);

        return preg_replace_callback('~<iframe\b([^>]*)>~i', function ($m) use ($cat) {
            $attrs = preg_replace('~(?<![\w-])src\s*=~i', 'data-src=', $m[1]);

            return '<iframe data-consent="'.$cat.'"'.$attrs.'>';
        }, $html);
    }
}
