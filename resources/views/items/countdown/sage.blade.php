{{--
    Sage: the download as a ticket (details on the left, a perforated stub with the countdown
    on the right) with an ad beside it, the membership band right under it, then more sponsors.
    Ticket, ad and band all fit on the first screen.
--}}
@php($size = $link->file_size ?? $item->file_size)
<div class="mx-auto max-w-7xl space-y-5">
    <x-ad-slot zone="download_countdown_top" :category="$item->category_id" :label="true"/>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-center">
    <section class="panel panel-solid relative" data-countdown="{{ $seconds }}" aria-live="polite">
        <div class="grid md:grid-cols-[minmax(0,1fr)_17rem]">
            <div class="p-6 sm:p-7">
                <p class="text-sm font-medium text-brand">Your download</p>
                <h1 class="mt-2 text-3xl leading-tight sm:text-4xl">{{ $item->title }}</h1>
                <dl class="mt-4 grid max-w-md grid-cols-3 gap-4 text-sm">
                    <div><dt class="text-muted">Version</dt><dd class="mt-0.5 font-medium">{{ $item->version ?: '—' }}</dd></div>
                    <div><dt class="text-muted">Size</dt><dd class="mt-0.5 font-medium">{{ $size ?: '—' }}</dd></div>
                    <div><dt class="text-muted">Option</dt><dd class="mt-0.5 truncate font-medium">{{ $link->optionName() }}</dd></div>
                </dl>
                @include('items.countdown._option', ['class' => 'mt-3 text-sm text-muted'])
            </div>

            {{-- The stub: dashed edge with two notches, the seconds in large serif figures --}}
            <div class="relative border-t-2 border-dashed border-rule p-6 text-center md:border-t-0 md:border-l-2 sm:p-7">
                <span class="ticket-notch -top-3 hidden md:block md:left-0" aria-hidden="true"></span>
                <span class="ticket-notch -bottom-3 hidden md:block md:left-0" aria-hidden="true"></span>
                <div data-waiting>
                    <p class="text-sm text-muted">Ready in</p>
                    <p class="font-display text-6xl font-semibold leading-none tabular-nums"><span data-seconds>{{ $seconds }}</span></p>
                    <p class="mt-1 text-sm text-muted">seconds</p>
                    <div class="mx-auto mt-4 h-1.5 max-w-40 overflow-hidden rounded-full bg-raised" role="presentation">
                        <div data-meter class="h-full w-0 bg-brand" style="transition: width 1s linear"></div>
                    </div>
                </div>
                <div data-ready hidden class="py-3">
                    <span class="mx-auto grid size-14 place-items-center rounded-full bg-brand-soft text-brand"><x-ui-icon name="check" class="size-7"/></span>
                    <p class="mt-3 font-display text-xl font-semibold">Ready</p>
                </div>
            </div>
        </div>

        <div class="border-t border-rule px-6 py-4 sm:px-7">
            @include('items.countdown._ready', ['wide' => true])
            <div data-waiting class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
                <span>The download button appears here when the countdown ends.</span>
                @include('items.countdown._report-link')
            </div>
            <div data-ready hidden class="mt-4 text-center">@include('items.countdown._report-link')</div>
        </div>
    </section>
    <x-ad-slot zone="download_side_left" :category="$item->category_id" :label="true"/>
    </div>

    <x-member-cta variant="band"/>

    <section aria-label="From our sponsors" class="pt-3">
        <h2 class="mb-3 text-center font-display text-lg text-muted">From our sponsors</h2>
        <div class="grid justify-items-center gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <x-ad-slot zone="download_below_button" :category="$item->category_id"/>
            <x-ad-slot zone="download_side_left_2" :category="$item->category_id"/>
            <x-ad-slot zone="download_grid_3" :category="$item->category_id" class="hidden lg:flex"/>
        </div>
    </section>

    @include('items.countdown._other-links')

    <x-ad-slot zone="download_countdown_bottom" :category="$item->category_id" :label="true"/>
</div>
