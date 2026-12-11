{{--
    Midnight: the ring sits beside the title and button, the "waiting is optional" comparison
    right under it, and two ads in the column alongside: all on the first screen.
--}}
@php
    $r = 54;
    $circumference = round(2 * M_PI * $r, 2);
@endphp
<div class="mx-auto max-w-6xl">
    <x-ad-slot zone="download_countdown_top" :category="$item->category_id" :label="true" class="mb-5"/>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_336px] lg:items-start">
        <div class="min-w-0 space-y-4">
            <section class="panel p-6 sm:p-7" data-countdown="{{ $seconds }}" aria-live="polite">
                <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-center">
                    <div class="relative size-32 shrink-0">
                        <svg viewBox="0 0 120 120" class="size-full -rotate-90" aria-hidden="true">
                            <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke="var(--c-rule)" stroke-width="8"/>
                            <circle data-ring cx="60" cy="60" r="{{ $r }}" fill="none" stroke="var(--c-brand)" stroke-width="8" stroke-linecap="round"
                                    stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference }}"
                                    style="transition: stroke-dashoffset 1s linear"/>
                        </svg>
                        <div class="absolute inset-0 grid place-items-center">
                            <span data-waiting class="font-display text-5xl font-bold tabular-nums"><span data-seconds>{{ $seconds }}</span></span>
                            <span data-ready hidden class="text-brand"><x-ui-icon name="download" class="size-12"/></span>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 text-center sm:text-left">
                        <p class="text-sm text-muted">{{ $link->optionName() }} for</p>
                        <h1 class="mt-1 font-display text-3xl font-bold leading-tight">{{ $item->title }}
                            @if ($item->version)<span class="font-sans text-base font-medium text-muted">{{ $item->version }}</span>@endif
                        </h1>
                        @include('items.countdown._option', ['class' => 'mt-1 text-sm text-muted'])
                        <div data-waiting class="mt-3">
                            <p class="font-medium">Your download link will be ready in a few seconds.</p>
                            <p class="mt-0.5 text-sm text-muted">Keep this tab open. The button appears right here.</p>
                        </div>
                        @include('items.countdown._ready', ['class' => 'mt-4'])
                    </div>
                </div>
                <div class="mt-5 flex justify-center border-t border-rule pt-4 sm:justify-end">
                    @include('items.countdown._report-link')
                </div>
            </section>

            <x-member-cta variant="compare" :seconds="$seconds"/>
        </div>

        <div class="space-y-5">
            <x-ad-slot zone="download_countdown_main" :category="$item->category_id" :label="true"/>
            <x-ad-slot zone="download_below_button" :category="$item->category_id" :label="true"/>
        </div>
    </div>

    <div class="mt-6 space-y-6">
        @include('items.countdown._other-links')
    </div>

    <x-ad-slot zone="download_countdown_bottom" :category="$item->category_id" :label="true" class="mt-6"/>
</div>
