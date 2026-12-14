@php
    $body = safe_html($post->body);
    // Table of contents from the article's H2s that have an id (articles from content/blog/ always do).
    preg_match_all('/<h2[^>]*\bid="([^"]+)"[^>]*>(.*?)<\/h2>/is', $body, $tocMatches, PREG_SET_ORDER);
    $toc = collect($tocMatches)->map(fn ($m) => ['id' => $m[1], 'text' => trim(html_entity_decode(strip_tags($m[2])))]);
    $faq = collect($post->faq ?? [])->filter(fn ($q) => filled($q['question'] ?? null) && filled($q['answer'] ?? null));
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $post->title,
        'description' => $post->excerpt,
        'image' => $post->image ? asset('storage/'.$post->image) : null,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name] : null,
    ]);
    $faqSchema = $faq->isEmpty() ? null : [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faq->map(fn ($q) => [
            '@type' => 'Question',
            'name' => $q['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['answer']],
        ])->values()->all(),
    ];
@endphp
<x-layout :title="$post->seo_title ?: $post->title" :description="$post->seo_description ?: $post->excerpt"
          :image="$post->image ? asset('storage/'.$post->image) : null">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @if ($faqSchema)<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>@endif
    </x-slot:head>

    @include('partials.breadcrumbs', ['crumbs' => ['Blog' => route('blog.index')]
        + ($post->category ? [$post->category->name => route('blog.category', $post->category)] : [])
        + [$post->title => null]])

    <article>
        <h1 class="max-w-[24ch] font-display text-4xl font-bold leading-tight">{{ $post->title }}</h1>
        <p class="mt-2 text-sm text-muted">
            @if ($post->author){{ $post->author->name }}, @endif
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('F j, Y') }}</time>
        </p>

        @if ($post->image)
            <figure class="mt-5">
                <img src="{{ asset('storage/'.$post->image) }}" alt="{{ $post->title }}" class="w-full rounded-lg border border-rule">
                @if ($post->image_credit)<figcaption class="mt-1 text-xs text-muted">{{ $post->image_credit }}</figcaption>@endif
            </figure>
        @endif

        @if ($toc->count() >= 3)
            <nav class="mt-6 max-w-[72ch] rounded-lg border border-rule bg-surface px-4 py-3" aria-labelledby="toc-title">
                <h2 id="toc-title" class="text-sm font-semibold uppercase tracking-wide text-muted">In this article</h2>
                <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm">
                    @foreach ($toc as $entry)
                        <li><a href="#{{ $entry['id'] }}" class="text-brand underline-offset-2 hover:underline">{{ $entry['text'] }}</a></li>
                    @endforeach
                    @if ($faq->isNotEmpty())<li><a href="#faq" class="text-brand underline-offset-2 hover:underline">Frequently asked questions</a></li>@endif
                </ol>
            </nav>
        @endif

        <div class="prose-site mt-6">{!! $body !!}</div>

        <x-ad-slot zone="blog_in_article" class="my-8"/>

        @if ($faq->isNotEmpty())
            <section class="mt-8 max-w-[72ch]" aria-labelledby="faq">
                <h2 id="faq" class="section-title text-2xl">Frequently asked questions</h2>
                <div class="mt-3 divide-y divide-rule rounded-lg border border-rule bg-surface">
                    @foreach ($faq as $q)
                        <details class="group px-4 py-3">
                            <summary class="cursor-pointer list-none font-semibold">{{ $q['question'] }}</summary>
                            <p class="mt-2 text-muted">{{ $q['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif
    </article>

    @if ($more->isNotEmpty())
        <section class="mt-10" aria-labelledby="more-posts">
            <h2 id="more-posts" class="section-title mb-3 text-2xl">Keep reading</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($more as $other)
                    @include('blog._card', ['post' => $other])
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
