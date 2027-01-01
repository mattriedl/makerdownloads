<x-layout title="Membership" description="Download instantly with no countdown and no ads. See what a membership includes and how it works, then pick the plan that best suits how often you download." :sidebar="false">
    <div class="mx-auto max-w-4xl">
        <header class="text-center">
            <h1 class="font-display text-4xl font-bold">Download without the wait</h1>
            <p class="mx-auto mt-3 max-w-[52ch] text-muted">Members skip the countdown page, never see ads and get every download first. Pick a plan below.</p>
        </header>

        <div class="mt-10 grid gap-5 {{ [1 => 'mx-auto max-w-md', 2 => 'md:grid-cols-2'][$plans->count()] ?? 'md:grid-cols-3' }}">
            @foreach ($plans as $plan)
                @php($best = $loop->count > 1 && $plan->interval === 'year')
                <section class="panel relative flex flex-col p-6 {{ $best ? 'border-brand ring-1 ring-brand' : '' }}">
                    @if ($best)<p class="absolute -top-3 left-6 rounded-full bg-brand px-3 py-0.5 text-xs font-semibold text-brand-ink">Best value</p>@endif
                    <h2 class="font-display text-xl font-semibold">{{ $plan->name }}</h2>
                    <p class="mt-3"><span class="font-display text-4xl font-bold">{{ \App\Support\Membership::money((float) $plan->price, $plan->currency) }}</span>
                        <span class="text-muted">/ {{ $plan->interval }}</span></p>
                    @if ($plan->interval === 'year')
                        <p class="text-sm text-muted">That’s {{ \App\Support\Membership::money($plan->price / 12, $plan->currency) }} a month</p>
                    @endif
                    @if ($plan->description)<p class="mt-3 text-sm text-muted">{{ $plan->description }}</p>@endif
                    <ul class="mt-4 flex-1 space-y-2 text-sm">
                        @foreach (\App\Support\Membership::PERK_LABELS as $perk => $label)
                            @if ($plan->hasPerk($perk))
                                <li class="flex gap-2"><x-ui-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand"/>{{ $label }}</li>
                            @endif
                        @endforeach
                        @if ($plan->trial_days)
                            <li class="flex gap-2"><x-ui-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand"/>{{ $plan->trial_days }}-day free trial</li>
                        @endif
                    </ul>
                    @if ($checkoutOpen)
                        <a href="{{ auth()->check() ? route('account') : (setting('registration_enabled', true) ? route('register') : route('login')) }}" class="btn-download mt-6 w-full text-base">Choose {{ $plan->name }}</a>
                    @else
                        <span class="mt-6 block rounded-md border border-dashed border-rule px-4 py-3 text-center text-sm text-muted">Online sign-up opens soon</span>
                    @endif
                </section>
            @endforeach
        </div>

        @unless ($checkoutOpen)
            <p class="mt-6 text-center text-sm text-muted">
                @if (auth()->guest() && setting('registration_enabled', true))<a href="{{ route('register') }}" class="font-semibold text-brand hover:underline">Create a free account</a> now to save favorites and be ready when it opens. @endif
                Questions? <a href="{{ route('contact') }}" class="text-ink underline">Contact us</a>.
            </p>
        @endunless
    </div>
</x-layout>
