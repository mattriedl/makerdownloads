@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'noindex' => false,
    'category' => null,
    'sidebar' => true,
    'headerAd' => true, // download pages place their own banner beside the timer instead
])
@php
    $siteName = setting('site_name', config('app.name'));
    $suffix = setting('seo_title_suffix') ?: ' | '.$siteName;
    $pageNo = max(1, (int) request()->query('page', 1));
    if ($title && $pageNo > 1) {
        $title .= ' – Page '.$pageNo;   // paged listings get their own title and description
    }
    $fullTitle = $title ? \Illuminate\Support\Str::limit($title, 70, '') : (setting('seo_home_title') ?: $siteName);
    if ($title && mb_strlen($fullTitle.$suffix) <= 70) {
        $fullTitle .= $suffix;   // the site name only when the whole title stays within 70 characters
    }
    $metaDescription = strip_tags((string) ($description ?: setting('seo_home_description') ?: setting('site_tagline')));
    if ($title && $pageNo > 1 && $metaDescription !== '') {
        $metaDescription = 'Page '.$pageNo.': '.$metaDescription;
    }
    $metaDescription = \Illuminate\Support\Str::limit($metaDescription, 160, '');
    $ogImage = $image ?: (setting('og_image') ? asset('storage/'.setting('og_image')) : null);
    $ogFallback = ! $ogImage;
    $ogImage = $ogImage ?: \App\Support\Branding::url(\App\Support\Themes::current(), 'icon-512.png');   // every page gets a share image
    $siteTheme = \App\Support\Themes::current();
    $theme = \App\Support\Themes::mode($siteTheme); // dark, light or auto
    $logo = setting('logo_dark') && $theme !== 'light' ? setting('logo_dark') : setting('logo');
    // With no uploaded logo, use the active theme's own (public/branding/{theme}/).
    $themeLogo = $logo ? null : \App\Support\Branding::url($siteTheme, 'logo.svg');
    $themeLogoDark = $themeLogo && $theme !== 'light' ? \App\Support\Branding::url($siteTheme, 'logo-dark.svg') : null;
    $nav = app(\App\Support\SiteData::class);
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="{{ $siteTheme }}" class="{{ $theme === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    @if ($metaDescription)<meta name="description" content="{{ $metaDescription }}">@endif
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @if ($noindex || setting('search_engines_blocked'))<meta name="robots" content="noindex, follow">@endif
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $title ?: $fullTitle }}">
    @if ($metaDescription)<meta property="og:description" content="{{ $metaDescription }}">@endif
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}"><meta name="twitter:card" content="{{ $ogFallback ? 'summary' : 'summary_large_image' }}">@endif
    @if (setting('google_site_verification'))<meta name="google-site-verification" content="{{ setting('google_site_verification') }}">@endif
    @if (setting('bing_site_verification'))<meta name="msvalidate.01" content="{{ setting('bing_site_verification') }}">@endif
    @if (setting('favicon'))
        <link rel="icon" href="{{ asset('storage/'.setting('favicon')) }}">
    @elseif ($themeFavicon = \App\Support\Branding::url($siteTheme, 'favicon.svg'))
        <link rel="icon" href="{{ $themeFavicon }}" type="image/svg+xml">
        @if ($themeFaviconPng = \App\Support\Branding::url($siteTheme, 'favicon-32.png'))<link rel="icon" href="{{ $themeFaviconPng }}" sizes="32x32" type="image/png">@endif
    @endif
    @if ($appleIcon = \App\Support\Branding::url($siteTheme, 'apple-touch-icon.png'))<link rel="apple-touch-icon" href="{{ $appleIcon }}">@endif
    @if ($theme === 'auto')
        <script>if (matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');</script>
    @endif
    @if ($siteTheme === 'midnight')<style>:root, .dark { --c-brand: {{ setting('primary_color', '#22c55e') }}; }</style>@endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Optional tags wait for the visitor's cookie choice (App\Support\Consent, resources/js/consent.js). --}}
    @if (setting('ads_enabled', true) && setting('adsense_publisher_id'))
        {!! \App\Support\Consent::gate('<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-'.e(setting('adsense_publisher_id')).'" crossorigin="anonymous"></script>', 'advertising') !!}
    @endif
    @if (setting('google_analytics_id'))
        {!! \App\Support\Consent::gate('<script async src="https://www.googletagmanager.com/gtag/js?id='.e(setting('google_analytics_id')).'"></script>'
            .'<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag(\'js\',new Date());gtag(\'config\','.json_encode((string) setting('google_analytics_id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP).');</script>', 'analytics') !!}
    @endif
    {!! \App\Support\Consent::code('consent_cmp_code') !!}
    {!! \App\Support\Consent::code('head_code') !!}
    @if (setting('custom_css'))<style>{!! strip_tags(setting('custom_css')) !!}</style>@endif
    {{ $head ?? '' }}
</head>
@php($protect = setting('content_protection', true) && (! auth()->user()?->isStaff() || request()->boolean('preview_protection')))
<body class="min-h-screen pb-16 md:pb-0"@if ($protect) data-protect="{{ setting('content_protection_message') ?: 'This function has been disabled on this website.' }}" @endif>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-brand focus:px-3 focus:py-2 focus:text-brand-ink">Skip to content</a>

<header class="site-header border-b border-rule bg-surface">
    <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3">
        <button type="button" class="-ml-1 rounded p-1.5 text-muted hover:text-ink lg:hidden" data-toggle="mobile-nav" aria-controls="mobile-nav" aria-expanded="false" aria-label="Open menu">
            <x-ui-icon name="menu" class="size-6"/>
        </button>
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ $siteName }} home">
            @if ($logo)
                <img src="{{ asset('storage/'.$logo) }}" alt="{{ $siteName }}" class="h-8 w-auto">
            @elseif ($themeLogoDark && $theme === 'dark')
                <img src="{{ $themeLogoDark }}" alt="{{ $siteName }}" class="h-8 w-auto">
            @elseif ($themeLogoDark)
                <img src="{{ $themeLogo }}" alt="{{ $siteName }}" class="h-8 w-auto dark:hidden">
                <img src="{{ $themeLogoDark }}" alt="{{ $siteName }}" class="hidden h-8 w-auto dark:block">
            @elseif ($themeLogo)
                <img src="{{ $themeLogo }}" alt="{{ $siteName }}" class="h-8 w-auto">
            @else
                <span class="grid size-8 place-items-center rounded-md bg-brand text-brand-ink"><x-ui-icon name="download" class="size-5"/></span>
                <span class="font-display text-xl font-bold">{{ $siteName }}</span>
            @endif
        </a>

        <form action="{{ route('search') }}" method="get" role="search" class="mx-auto hidden w-full max-w-xl md:block">
            <label for="q" class="sr-only">Search downloads</label>
            <div class="relative">
                <x-ui-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-muted"/>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search apps, games, templates…"
                       class="field h-11 pl-10 pr-24">
                <button class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded bg-brand px-3 py-1.5 text-sm font-semibold text-brand-ink">Search</button>
            </div>
        </form>

        <nav class="ml-auto hidden items-center gap-1 lg:flex" aria-label="Main">
            @foreach ($nav->menu('header') as $link)
                <a href="{{ $link->url }}" @if ($link->new_tab) target="_blank" rel="noopener" @endif
                   class="rounded px-3 py-2 text-sm font-medium text-muted hover:text-ink {{ url($link->url) === url()->current() ? 'text-ink' : '' }}">{{ $link->label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-2 lg:ml-2">
            @auth
                <a href="{{ route('account') }}" class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm font-medium hover:bg-raised" title="My account">
                    <span class="grid size-8 place-items-center rounded-full bg-raised font-display font-bold text-brand">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden xl:inline">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}</span>
                </a>
                <form method="post" action="{{ route('logout') }}" class="hidden sm:block">@csrf<button class="text-sm text-muted hover:text-ink">Sign out</button></form>
            @else
                <a href="{{ route('login') }}" class="rounded-md border border-rule px-3 py-1.5 text-sm font-medium hover:border-brand">Sign in</a>
            @endauth
        </div>
    </div>

    <form action="{{ route('search') }}" method="get" role="search" class="px-4 pb-3 md:hidden">
        <label for="q-mobile" class="sr-only">Search downloads</label>
        <input id="q-mobile" name="q" type="search" value="{{ request('q') }}" placeholder="Search downloads" class="field h-10">
    </form>

    <nav id="mobile-nav" class="border-t border-rule px-4 py-2 lg:hidden" aria-label="Main" hidden>
        @foreach ($nav->menu('header') as $link)
            <a href="{{ $link->url }}" class="block py-2 font-medium">{{ $link->label }}</a>
        @endforeach
        @auth
            <form method="post" action="{{ route('logout') }}">@csrf<button class="py-2 font-medium text-muted">Sign out</button></form>
        @endauth
    </nav>

    {{-- Category strip: the catalog's top level, always one tap away --}}
    <nav class="border-t border-rule" aria-label="Categories">
        <div class="scrollbar-none mx-auto flex max-w-7xl gap-1 overflow-x-auto px-4">
            @foreach ($nav->categories() as $cat)
                <a href="{{ route('categories.show', $cat) }}"
                   class="flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-medium {{ request()->route('category')?->id === $cat->id || request()->route('category')?->parent_id === $cat->id ? 'border-brand text-ink' : 'border-transparent text-muted hover:text-ink' }}">
                    <x-ui-icon :name="$cat->icon ?? 'folder'" class="size-4"/>{{ $cat->name }}
                </a>
            @endforeach
        </div>
    </nav>
</header>

@if ($headerAd)
    <x-ad-slot zone="header_leaderboard" :category="$category" class="mx-auto hidden max-w-7xl px-4 pt-4 md:flex"/>
    <x-ad-slot zone="header_mobile" :category="$category" class="px-4 pt-3 md:hidden"/>
@endif

<div class="mx-auto max-w-7xl px-4 py-6">
    @if ($sidebar)
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
            <main id="main" class="min-w-0">{{ $slot }}</main>
            <aside class="space-y-6" aria-label="Sidebar">
                <x-ad-slot zone="sidebar_top" :category="$category"/>
                {{ $aside ?? '' }}
                @include('partials.sidebar-popular')
                <x-ad-slot zone="sidebar_bottom" :category="$category"/>
                @include('partials.sidebar-categories')
                {{-- Last in the column so it can stay in view while scrolling without covering anything --}}
                <x-ad-slot zone="sidebar_middle" :category="$category" class="lg:sticky lg:top-4"/>
            </aside>
        </div>
    @else
        <main id="main">{{ $slot }}</main>
    @endif
</div>

<x-ad-slot zone="footer_leaderboard" :category="$category" class="mx-auto max-w-7xl px-4 pb-6"/>

<footer class="border-t border-rule bg-surface">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p class="font-display text-lg font-bold">{{ $siteName }}</p>
            <p class="mt-2 text-sm text-muted">{{ setting('footer_text') ?: setting('site_tagline') }}</p>
            @if ($social = setting('social_links'))
                <p class="mt-3 flex flex-wrap gap-3 text-sm">
                    @foreach ($social as $network => $url)
                        <a href="{{ $url }}" rel="noopener me" target="_blank" class="text-muted hover:text-ink">{{ ucfirst($network) }}</a>
                    @endforeach
                </p>
            @endif
        </div>
        <div>
            <p class="font-semibold">Browse</p>
            <ul class="mt-2 space-y-1.5 text-sm">
                @foreach ($nav->categories()->take(6) as $cat)
                    <li><a href="{{ route('categories.show', $cat) }}" class="text-muted hover:text-ink">{{ $cat->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="font-semibold">Lists</p>
            <ul class="mt-2 space-y-1.5 text-sm">
                <li><a href="{{ route('popular') }}" class="text-muted hover:text-ink">Most downloaded</a></li>
                <li><a href="{{ route('latest') }}" class="text-muted hover:text-ink">New and updated</a></li>
                <li><a href="{{ route('top-rated') }}" class="text-muted hover:text-ink">Top rated</a></li>
                <li><a href="{{ route('blog.index') }}" class="text-muted hover:text-ink">Blog</a></li>
                <li><a href="{{ route('tools.index') }}" class="text-muted hover:text-ink">Free tools</a></li>
            </ul>
        </div>
        <div>
            <p class="font-semibold">About</p>
            <ul class="mt-2 space-y-1.5 text-sm">
                @foreach ($nav->footerPages() as $page)
                    <li><a href="{{ route('pages.show', $page->slug) }}" class="text-muted hover:text-ink">{{ $page->title }}</a></li>
                @endforeach
                @foreach ($nav->menu('footer') as $link)
                    <li><a href="{{ $link->url }}" class="text-muted hover:text-ink">{{ $link->label }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="border-t border-rule py-4 text-center text-xs text-muted">
        © {{ date('Y') }} {{ $siteName }}. Downloads link to their publishers; trademarks belong to their owners.
        @if (\App\Support\Consent::enabled())
            <span class="mt-2 flex flex-wrap justify-center gap-x-4 gap-y-1">
                <button type="button" class="underline-offset-2 hover:text-ink hover:underline" data-consent-open>Cookie settings</button>
                <button type="button" class="underline-offset-2 hover:text-ink hover:underline" data-consent-open="optout">Do Not Sell or Share My Personal Information</button>
            </span>
        @endif
    </div>
</footer>

<x-ad-slot zone="sticky_mobile_footer" class="fixed inset-x-0 bottom-0 z-40 bg-surface/95 py-1 md:hidden"/>

@if (\App\Support\Consent::enabled())
    @include('partials.consent')
@endif

@if (app(\App\Support\AdTracker::class)->needsBannerPromote)
    <script>
        // Give each BannerPromote slot its spot name (the smaller phone spot on narrow screens),
        // then load BannerPromote's script once for the whole page.
        (function () {
            var phone = !window.matchMedia('(min-width: 768px)').matches;
            document.querySelectorAll('[data-bp-spot]').forEach(function (el) {
                // Slots hidden at this screen size (e.g. the desktop header banner on a phone) stay empty.
                if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') return;
                var usePhone = phone && el.dataset.bpMobileSpot;
                el.setAttribute('data-gb-spot', usePhone ? el.dataset.bpMobileSpot : el.dataset.bpSpot);
                el.style.minHeight = (usePhone ? el.dataset.bpMobileHeight : el.dataset.bpHeight) + 'px';
            });
        })();
    </script>
    <script src="{{ \App\Support\BannerPromote::scriptUrl() }}" async></script>
@endif
{!! \App\Support\Consent::code('live_chat_code') !!}
{!! \App\Support\Consent::code('body_end_code') !!}
</body>
</html>
