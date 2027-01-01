@php
    $faq = collect($tool['faq'] ?? []);
    $allowance = \App\Support\Tools::allowance(auth()->user());
    $accountOnly = ($tool['access'] ?? 'basic') === 'account';
    $canRegister = (bool) setting('registration_enabled', true) && \Illuminate\Support\Facades\Route::has('register');
    $gate = [
        'use' => route('tools.use', $tool['slug']),
        'signIn' => route('tools.sign-in', $tool['slug']),
        'register' => $canRegister ? route('register') : null,
        'name' => $tool['title'],
        'tier' => $allowance['tier'],
        'wait' => $allowance['wait'],
        'accountWait' => max(0, (int) setting('tools_account_wait', 5)),
        'accountLimit' => max(1, (int) setting('tools_account_daily_limit', 50)),
    ];
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => $tool['title'],
        'description' => $tool['seo_description'],
        'url' => route('tools.show', $tool['slug']),
        'applicationCategory' => 'MultimediaApplication',
        'operatingSystem' => 'Any (runs in a web browser)',
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
    ];
    $faqSchema = $faq->isEmpty() ? null : [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faq->map(fn ($q) => [
            '@type' => 'Question',
            'name' => $q[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]],
        ])->values()->all(),
    ];
@endphp
<x-layout :title="$tool['seo_title']" :description="$tool['seo_description']">
    <x-slot:head>
        @vite('resources/js/tools/index.js')
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @if ($faqSchema)<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>@endif
    </x-slot:head>

    @include('partials.breadcrumbs', ['crumbs' => ['Free tools' => route('tools.index'), $tool['name'] => null]])

    <h1 class="font-display text-4xl font-bold">{{ $tool['title'] }}</h1>
    <div class="prose-site mt-3">@include('tools.content.'.$tool['slug'], ['part' => 'intro'])</div>
    <p class="mt-3 flex items-center gap-2 text-sm text-muted">
        <x-ui-icon name="shield" class="size-4 text-brand"/>
        Your files stay on your device: this tool runs in your browser and nothing is uploaded.
    </p>

    <div class="mt-5" data-gate="{{ json_encode($gate, JSON_UNESCAPED_SLASHES) }}">@include('tools.widgets.'.$tool['widget'], ['output' => $tool['output'] ?? null, 'allowBatch' => $allowance['tier'] !== 'guest'])</div>
    <p class="mt-2 text-sm text-muted">
        @if (($tool['downloads'] ?? true) === false)
            {{-- calculators: nothing to download, no allowance to explain --}}
        @elseif ($allowance['tier'] === 'guest')
            @if ($accountOnly)
                Try it free right here. Downloading the result needs a free account:
            @else
                Free without an account: {{ $allowance['limit'] }} downloads a day, with a {{ $allowance['wait'] }}-second wait.
                Free accounts get {{ $gate['accountLimit'] }} a day{{ $gate['accountWait'] < $allowance['wait'] ? ' and a shorter wait' : '' }}:
            @endif
            <a href="{{ $gate['signIn'] }}" class="text-brand underline-offset-2 hover:underline">sign in</a>@if ($canRegister) or <a href="{{ route('register') }}" class="text-brand underline-offset-2 hover:underline">create an account</a>@endif.
        @elseif ($allowance['tier'] === 'account')
            Signed in: {{ $allowance['limit'] === null ? 'no daily limit' : $allowance['limit'].' downloads a day' }}{{ $allowance['wait'] ? ', with a '.$allowance['wait'].'-second wait' : '' }}.
        @endif
    </p>

    <x-ad-slot zone="blog_in_article" class="my-8"/>

    <div class="prose-site mt-8">@include('tools.content.'.$tool['slug'], ['part' => 'body'])</div>

    @if ($faq->isNotEmpty())
        <section class="mt-8 max-w-[72ch]" aria-labelledby="faq">
            <h2 id="faq" class="section-title text-2xl">Frequently asked questions</h2>
            <div class="mt-3 divide-y divide-rule rounded-lg border border-rule bg-surface">
                @foreach ($faq as [$question, $answer])
                    <details class="group px-4 py-3">
                        <summary class="cursor-pointer list-none font-semibold">{{ $question }}</summary>
                        <p class="mt-2 text-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-10" aria-labelledby="more-tools">
        <h2 id="more-tools" class="section-title text-2xl">More free maker tools</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($related as $slug => $other)
                @include('tools.partials.card', ['slug' => $slug, 'tool' => $other])
            @endforeach
        </div>
        <p class="mt-3 text-sm"><a href="{{ route('tools.index') }}" class="text-brand underline-offset-2 hover:underline">See all tools</a></p>
    </section>
</x-layout>
