{{--
    Studio: three columns on desktop. Two rectangles on the left, the timer in the middle,
    a half-page ad that stays in view on the right. Phones get the timer first, then ads.
--}}
@php($size = $link->file_size ?? $item->file_size)
<div class="mx-auto max-w-7xl">
    <x-ad-slot zone="download_countdown_top" :category="$item->category_id" :label="true" class="mb-5"/>

    <div class="grid gap-6 lg:grid-cols-[300px_minmax(0,1fr)_300px]">
        <div class="hidden space-y-6 lg:block">
            <x-ad-slot zone="download_side_left" :category="$item->category_id" :label="true"/>
            <x-ad-slot zone="download_side_left_2" :category="$item->category_id" :label="true" class="lg:sticky lg:top-4"/>
        </div>

        <div class="min-w-0 space-y-4">
            <section class="panel overflow-hidden" data-countdown="{{ $seconds }}" aria-live="polite">
                <div class="border-b border-rule px-6 py-4 sm:px-7">
                    <p class="text-sm text-muted">{{ $link->optionName() }}</p>
                    <h1 class="mt-1 text-2xl font-bold leading-tight sm:text-3xl">{{ $item->title }}</h1>
                    <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                        @if ($item->version)<span>Version {{ $item->version }}</span>@endif
                        @if ($size)<span>{{ $size }}</span>@endif
                        @if ($item->category)<span>{{ $item->category->name }}</span>@endif
                    </p>
                    @include('items.countdown._option', ['class' => 'mt-1 text-sm text-muted'])
                </div>

                <div class="px-6 py-5 sm:px-7">
                    <div data-waiting>
                        <p class="text-sm font-medium text-muted">Your link is being prepared</p>
                        <p class="mt-1 flex items-baseline gap-2">
                            <span data-seconds class="text-5xl font-bold leading-none tabular-nums tracking-tight text-ink">{{ $seconds }}</span>
                            <span class="text-lg text-muted">seconds</span>
                        </p>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-raised" role="presentation">
                            <div data-meter class="h-full w-0 rounded-full bg-brand" style="transition: width 1s linear"></div>
                        </div>
                        <p class="mt-2 text-sm text-muted">Keep this tab open. The button appears here when the link is ready.</p>
                    </div>

                    <div data-ready hidden>
                        <p class="flex items-center gap-2 text-sm font-medium text-brand"><x-ui-icon name="check" class="size-4"/> Your link is ready</p>
                    </div>
                    @include('items.countdown._ready', ['class' => 'mt-4', 'wide' => true])
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-rule bg-raised/60 px-6 py-3 sm:px-7">
                    <span class="text-sm text-muted">Links are checked every night.</span>
                    @include('items.countdown._report-link')
                </div>
            </section>

            <x-member-cta variant="card"/>

            {{-- Under the button, after a clear gap so it is never mistaken for the download itself --}}
            <x-ad-slot zone="download_below_button" :category="$item->category_id" :label="true" class="pt-2"/>
            <x-ad-slot zone="download_countdown_main" :category="$item->category_id" :label="true" class="lg:hidden"/>

            @include('items.countdown._other-links')
        </div>

        <div class="hidden lg:block">
            <x-ad-slot zone="download_rail" :category="$item->category_id" :label="true" class="lg:sticky lg:top-4"/>
        </div>
    </div>

    <x-ad-slot zone="download_countdown_bottom" :category="$item->category_id" :label="true" class="mt-8"/>
</div>
