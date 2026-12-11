{{--
    Aubergine: split page. The timer and button sit in a column that stays in view on the left;
    on the right the priced plans come first, level with the timer, then a scrolling column of ads.
--}}
@php($size = $link->file_size ?? $item->file_size)
<div class="mx-auto max-w-7xl">
    <x-ad-slot zone="download_countdown_top" :category="$item->category_id" :label="true" class="mb-5"/>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] lg:items-start">
        <div class="space-y-4 lg:sticky lg:top-4">
            <section class="panel p-6 text-center" data-countdown="{{ $seconds }}" aria-live="polite">
                <p class="text-sm text-muted">{{ $link->optionName() }}</p>
                <h1 class="mt-1 text-xl font-semibold leading-tight">{{ $item->title }}</h1>
                @include('items.countdown._option', ['class' => 'mt-1 text-xs text-muted'])
                <p class="mt-1 text-sm text-muted">@if ($item->version)v{{ $item->version }}@endif @if ($size) · {{ $size }}@endif</p>

                {{-- A ring that fills as the seconds run down --}}
                <div data-conic class="conic-ring mx-auto mt-5 grid size-36 place-items-center rounded-full p-2" role="presentation">
                    <div class="grid size-full place-items-center rounded-full bg-surface">
                        <div data-waiting>
                            <span data-seconds class="block text-5xl font-semibold leading-none tabular-nums">{{ $seconds }}</span>
                            <span class="mt-1 block text-sm text-muted">seconds</span>
                        </div>
                        <span data-ready hidden class="text-brand"><x-ui-icon name="download" class="size-12"/></span>
                    </div>
                </div>

                <p data-waiting class="mt-4 text-sm text-muted">Keep this tab open. Your button appears here.</p>
                @include('items.countdown._ready', ['class' => 'mt-4', 'wide' => true])

                <div class="mt-4 border-t border-rule pt-3">@include('items.countdown._report-link')</div>
            </section>
        </div>

        <div class="min-w-0 space-y-5">
        {{-- The plans sit at the top of the right column, level with the timer --}}
        <x-member-cta variant="spotlight"/>

        <section aria-label="From our sponsors" class="min-w-0">
            <p class="ad-label">From our sponsors</p>
            <div class="grid justify-items-center gap-6 xl:grid-cols-2">
                <x-ad-slot zone="download_below_button" :category="$item->category_id"/>
                <x-ad-slot zone="download_below_button_2" :category="$item->category_id" class="hidden md:flex"/>
                <x-ad-slot zone="download_rail" :category="$item->category_id" class="xl:row-span-2"/>
                <x-ad-slot zone="download_grid_3" :category="$item->category_id"/>
                <x-ad-slot zone="download_countdown_main" :category="$item->category_id" class="hidden md:flex"/>
            </div>
            <div class="mt-8 space-y-6">
                @include('items.countdown._other-links')
            </div>
        </section>
        </div>
    </div>

    <x-ad-slot zone="download_countdown_bottom" :category="$item->category_id" :label="true" class="mt-8"/>
</div>
