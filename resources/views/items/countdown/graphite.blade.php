{{--
    Graphite: the timer as a segmented meter with a short checklist, the button full width,
    two large rectangles side by side under it, and a half-page ad that stays in view.
--}}
@php
    $size = $link->file_size ?? $item->file_size;
    $steps = ['Finding the file', 'Checking the link is live', 'Ready to download'];
@endphp
<div class="mx-auto max-w-7xl">
    <x-ad-slot zone="download_countdown_top" :category="$item->category_id" :label="true" class="mb-5"/>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            <x-member-cta variant="strip"/>

            <section class="panel p-6 sm:p-8" data-countdown="{{ $seconds }}" aria-live="polite">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h1 class="text-3xl leading-tight sm:text-4xl">{{ $item->title }}</h1>
                        <p class="mt-1 text-sm text-muted">
                            <span class="font-medium text-ink">{{ $link->optionName() }}</span>@if ($item->version) · v{{ $item->version }}@endif @if ($size) · {{ $size }}@endif
                        </p>
                        @include('items.countdown._option', ['class' => 'mt-1 text-sm text-muted'])
                    </div>
                    <p data-waiting class="shrink-0 text-right leading-none">
                        <span data-seconds class="font-display text-6xl font-bold tabular-nums text-brand">{{ $seconds }}</span><span class="ml-1 text-xl text-muted">s</span>
                    </p>
                </div>

                <div data-segments class="mt-7 grid grid-cols-12 gap-1.5" role="presentation">
                    @for ($i = 0; $i < 12; $i++)
                        <span class="h-2.5 rounded-full bg-raised transition-colors duration-500"></span>
                    @endfor
                </div>

                <ol class="mt-6 grid gap-3 text-sm sm:grid-cols-3">
                    @foreach ($steps as $i => $step)
                        <li data-step="{{ ($i + 1) / count($steps) }}" class="group flex items-center gap-2.5 text-muted data-[state=active]:text-ink data-[state=done]:text-ink">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full border border-rule text-xs font-semibold group-data-[state=active]:border-brand group-data-[state=active]:text-brand group-data-[state=done]:border-brand group-data-[state=done]:bg-brand group-data-[state=done]:text-brand-ink">
                                <span class="group-data-[state=done]:hidden">{{ $i + 1 }}</span>
                                <x-ui-icon name="check" class="hidden size-3.5 group-data-[state=done]:block"/>
                            </span>
                            {{ $step }}
                        </li>
                    @endforeach
                </ol>

                @include('items.countdown._ready', ['class' => 'mt-8', 'wide' => true])
                <p data-waiting class="mt-8 rounded-lg border border-dashed border-rule px-4 py-3.5 text-center text-sm text-muted">
                    The download button appears here when the countdown ends. Keep this tab open.
                </p>
                <div class="mt-6 flex justify-end">
                    @include('items.countdown._report-link')
                </div>
            </section>

            {{-- Two rectangles side by side, a clear gap below the button --}}
            <section aria-label="From our sponsors" class="pt-2">
                <p class="ad-label">From our sponsors</p>
                <div class="grid justify-items-center gap-4 md:grid-cols-2">
                    <x-ad-slot zone="download_below_button" :category="$item->category_id"/>
                    <x-ad-slot zone="download_below_button_2" :category="$item->category_id" class="hidden md:flex"/>
                </div>
            </section>

            @include('items.countdown._other-links')
        </div>

        <div class="space-y-6">
            <x-ad-slot zone="download_rail" :category="$item->category_id" :label="true" class="lg:sticky lg:top-4"/>
        </div>
    </div>

    <x-ad-slot zone="download_countdown_bottom" :category="$item->category_id" :label="true" class="mt-8"/>
</div>
