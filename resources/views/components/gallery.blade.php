@props(['item'])
{{--
    Screenshot gallery: a large viewer with previous/next and a counter, a wrapping grid of
    thumbnails under it (nothing cut off however many there are), and a full-screen view.
    Works without JavaScript as a plain grid of links.
--}}
@php
    $shots = $item->screenshots->values();
    $alt = fn ($shot, $i) => $shot->caption ?: $item->title.' – image '.($i + 1);
@endphp
<div data-gallery class="space-y-3">
    <div class="relative overflow-hidden rounded-[var(--r-panel)] border border-rule bg-raised">
        <button type="button" data-gallery-open class="block w-full cursor-zoom-in" aria-label="View larger">
            <img data-gallery-main src="{{ \App\Support\Images::preview($shots[0]->path, 1200) }}" alt="{{ $alt($shots[0], 0) }}"
                 class="mx-auto h-64 w-full object-contain sm:h-80 lg:h-96" decoding="async">
        </button>
        @if ($shots->count() > 1)
            <button type="button" data-gallery-prev class="absolute left-2 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-surface/90 text-ink shadow hover:bg-surface" aria-label="Previous image">
                <x-ui-icon name="chevron-left" class="size-5"/>
            </button>
            <button type="button" data-gallery-next class="absolute right-2 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-surface/90 text-ink shadow hover:bg-surface" aria-label="Next image">
                <x-ui-icon name="chevron-right" class="size-5"/>
            </button>
            <p class="absolute bottom-2 right-2 rounded-full bg-surface/90 px-2.5 py-0.5 text-xs font-medium tabular-nums" aria-live="polite">
                <span data-gallery-index>1</span> / {{ $shots->count() }}
            </p>
        @endif
    </div>

    <p data-gallery-caption class="-mt-1 min-h-5 text-sm text-muted">{{ $shots[0]->caption }}</p>

    @if ($shots->count() > 1)
        <ul class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8" aria-label="All images">
            @foreach ($shots as $i => $shot)
                <li>
                    <a href="{{ \App\Support\Images::preview($shot->path, 1920) }}" data-gallery-thumb="{{ $i }}"
                       data-large="{{ \App\Support\Images::preview($shot->path, 1200) }}" data-full="{{ \App\Support\Images::preview($shot->path, 1920) }}" data-alt="{{ $alt($shot, $i) }}" data-caption="{{ $shot->caption }}" title="{{ $shot->caption }}"
                       class="block overflow-hidden rounded-md border-2 {{ $i === 0 ? 'border-brand' : 'border-transparent' }} bg-raised hover:border-rule focus-visible:border-brand"
                       aria-label="Show image {{ $i + 1 }}" @if ($i === 0) aria-current="true" @endif>
                        <img src="{{ \App\Support\Images::preview($shot->path, 240) }}" alt="{{ $alt($shot, $i) }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <a hidden data-gallery-thumb="0" data-large="{{ \App\Support\Images::preview($shots[0]->path, 1200) }}" data-full="{{ \App\Support\Images::preview($shots[0]->path, 1920) }}" data-alt="{{ $alt($shots[0], 0) }}"></a>
    @endif

    <dialog data-gallery-dialog class="m-auto max-h-[95vh] w-[min(80rem,96vw)] rounded-[var(--r-panel)] border border-rule bg-surface p-0 text-ink backdrop:bg-black/80">
        <div class="relative">
            <img data-gallery-full src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="" class="mx-auto max-h-[88vh] w-auto object-contain">
            <button type="button" data-gallery-close class="absolute right-2 top-2 grid size-10 place-items-center rounded-full bg-surface/90 shadow" aria-label="Close"><x-ui-icon name="x" class="size-5"/></button>
            @if ($shots->count() > 1)
                <button type="button" data-gallery-prev class="absolute left-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-surface/90 shadow" aria-label="Previous image"><x-ui-icon name="chevron-left" class="size-5"/></button>
                <button type="button" data-gallery-next class="absolute right-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-surface/90 shadow" aria-label="Next image"><x-ui-icon name="chevron-right" class="size-5"/></button>
            @endif
        </div>
    </dialog>
</div>
