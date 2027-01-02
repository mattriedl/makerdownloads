{{--
    Download options, below the screenshots and details. Every option says what it contains,
    what file arrives (a .zip, or the file itself) and how big it is, so visitors can choose.
--}}
@php
    $options = $item->activeLinks->map(fn ($link) => ['link' => $link, 'name' => $link->optionName(), 'c' => \App\Support\LinkContents::for($link)]);
    $many = $options->count() > 1;
    // "Complete pack" plus one option per file type, or options that are parts/versions of the pack.
    $byFormat = $many && $options->first()['name'] === 'Complete pack'
        && $options->slice(1)->every(fn ($o) => $o['link']->formatList() !== []);
    $allZip = $options->every(fn ($o) => $o['c']['delivery'] === 'zip');
    $packed = $options->flatMap(fn ($o) => $o['c']['packed'])->reject(fn ($e) => $e === 'zip')->unique()->values();
    // Packed archives sent inside a zip, or sent as themselves (one-file options).
    $packedInZip = $options->filter(fn ($o) => $o['c']['delivery'] === 'zip')->isNotEmpty();
@endphp
<section id="download" class="mt-8 scroll-mt-4" aria-labelledby="download-title">
    <h2 id="download-title" class="section-title">Download {{ $item->title }}</h2>

    @if ($options->isEmpty())
        <p class="mt-3 rounded-md border border-rule px-4 py-3 text-muted">No download available right now.</p>
    @else
        <p class="mt-1 max-w-[75ch] text-sm text-muted">
            @if ($byFormat)
                Choose one option. The complete pack has every file; the others hold a single file type, so they download faster.
            @elseif ($many)
                Choose one option. Each one holds a different part or version of the pack.
            @endif
            @if ($allZip)
                {{ $many ? 'Each option' : 'It' }} downloads as one .zip file, made for you when you click.
            @endif
        </p>

        <ul class="panel mt-4 divide-y divide-rule">
            @foreach ($options as $i => $o)
                @php($c = $o['c'])
                <li class="grid items-center gap-4 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:p-5">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-display text-lg font-semibold">{{ $o['name'] }}</span>
                            @if ($many && $i === 0 && $o['name'] === 'Complete pack')
                                <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs font-medium text-brand">Everything</span>
                            @endif
                        </p>
                        <dl class="mt-1.5 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_minmax(0,1fr)]">
                            @if ($c['summary'])
                                <dt class="text-muted">Contains</dt>
                                <dd>{{ $c['files'] }} {{ $c['files'] === 1 ? 'file' : 'files' }}: {{ $c['summary'] }}</dd>
                            @endif
                            <dt class="text-muted">You get</dt>
                            <dd>
                                @if ($c['delivery'] === 'zip')
                                    one <strong>.zip</strong> file
                                @elseif ($c['delivery'] === 'external')
                                    a page on {{ parse_url($o['link']->url, PHP_URL_HOST) }}
                                @else
                                    the file itself{{ $c['delivered_as'] ? ' ('.$c['delivered_as'].')' : '' }}
                                @endif
                                @if ($o['link']->file_size)· {{ $o['link']->file_size }}@endif
                            </dd>
                        </dl>
                    </div>
                    <a href="{{ route('items.get', [$item, $o['link']]) }}" rel="nofollow"
                       class="{{ $i === 0 ? 'btn-download' : 'btn-quiet justify-center font-semibold' }} w-full sm:w-auto sm:min-w-52">
                        <x-ui-icon name="download" class="{{ $i === 0 ? 'size-6' : 'size-4' }}"/>
                        {{ $many ? 'Download '.($o['name'] === 'Complete pack' ? 'everything' : str_replace(' files only', ' only', $o['name'])) : 'Download' }}
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($packed->isNotEmpty())
            <p class="mt-3 flex gap-2 rounded-md border border-rule bg-raised px-4 py-3 text-sm">
                <x-ui-icon name="shield" class="mt-0.5 size-4 shrink-0 text-muted"/>
                @if ($packedInZip)
                <span>Inside the .zip, this pack's files are packed in a {{ $packed->map(fn ($e) => strtoupper($e))->join(' and ') }} archive.
                    After unzipping, open that archive with a free tool such as <strong>7-Zip</strong> (Windows) or <strong>Keka</strong> (Mac).</span>
                @else
                <span>This pack's files are packed in a {{ $packed->map(fn ($e) => strtoupper($e))->join(' and ') }} archive.
                    Open it with a free tool such as <strong>7-Zip</strong> (Windows) or <strong>Keka</strong> (Mac).</span>
                @endif
            </p>
        @endif

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <x-member-cta variant="inline"/>
            <span class="flex items-center gap-1.5 text-xs text-muted"><x-ui-icon name="shield" class="size-4"/>Links checked daily</span>
        </div>
    @endif
</section>
