{{--
    "Report a problem" form, opened by any element with data-open-dialog="report-dialog".
    On a download page pass $link so the report names the exact mirror that failed.
--}}
@php($reportLink = $link ?? null)
<dialog id="report-dialog" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-[var(--r-panel)] border border-rule bg-surface p-0 text-ink backdrop:bg-black/60">
    <form method="post" action="{{ route('items.report', $item) }}" class="space-y-4 p-5">
        @csrf
        @if ($reportLink)
            <input type="hidden" name="item_link_id" value="{{ $reportLink->id }}">
            <input type="hidden" name="from_download" value="1">
        @endif
        <div class="flex items-start justify-between gap-3">
            <h2 class="font-display text-xl font-semibold">
                {{ $reportLink ? 'Report this download' : 'Report a problem with '.$item->title }}
            </h2>
            <button type="button" data-close-dialog class="text-muted hover:text-ink" aria-label="Close"><x-ui-icon name="x"/></button>
        </div>
        @if ($reportLink)
            <p class="-mt-2 text-sm text-muted">{{ $item->title }} · {{ $reportLink->label }}</p>
        @endif
        <fieldset class="space-y-2">
            <legend class="mb-1 text-sm font-medium">What's wrong?</legend>
            @foreach (\App\Models\Report::labels() as $value => $label)
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="type" value="{{ $value }}" @checked(old('type', 'broken_link') === $value) class="accent-[var(--c-brand)]"> {{ $label }}</label>
            @endforeach
        </fieldset>
        <div>
            <label for="report-message" class="mb-1 block text-sm font-medium">Details</label>
            <textarea id="report-message" name="message" rows="4" class="field" maxlength="3000">{{ old('message') }}</textarea>
            <p class="mt-1 text-xs text-muted">Copyright owner? A formal notice is handled fastest: <a href="{{ route('copyright.create', ['item' => $item->slug]) }}" rel="nofollow" class="text-ink underline">submit a copyright notice</a>.</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="report-name" class="mb-1 block text-sm font-medium">Your name</label>
                <input id="report-name" name="name" value="{{ old('name') }}" class="field" maxlength="120" autocomplete="name">
            </div>
            <div>
                <label for="report-email" class="mb-1 block text-sm font-medium">Email</label>
                <input id="report-email" type="email" name="email" value="{{ old('email') }}" class="field" maxlength="190" autocomplete="email">
            </div>
        </div>
        <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
        @if ($errors->any())
            <ul class="rounded-md border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-700 dark:text-red-300">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <x-captcha/>
        <div class="flex justify-end gap-2">
            <button type="button" data-close-dialog class="btn-quiet">Cancel</button>
            <button class="rounded-md bg-brand px-4 py-2 font-semibold text-brand-ink">Send report</button>
        </div>
    </form>
</dialog>
@if ($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('report-dialog')?.showModal());</script>
@endif
