{{-- The real download button, revealed when the countdown ends. --}}
@php($size = $link->file_size ?? $item->file_size)
@if (session('status'))
    <p class="mb-4 text-sm font-medium text-ink" role="status">{{ session('status') }}</p>
@endif
<div data-ready hidden class="{{ $class ?? "" }}">
    <a href="{{ $goUrl }}" rel="nofollow" class="btn-download w-full {{ $wide ?? false ? '' : 'sm:w-auto sm:min-w-72' }}">
        <x-ui-icon name="download" class="size-6"/>
        @if ($link->type === 'external') Go to download
        @elseif (\App\Support\LinkContents::for($link)['delivery'] === 'zip') Download .zip
        @else Start download
        @endif
        @if ($size) <span class="font-sans text-base font-medium opacity-80">({{ $size }})</span>@endif
    </a>
    @if ($link->type === 'external')
        <p class="mt-3 flex items-center justify-center gap-1.5 text-sm text-muted">
            <x-ui-icon name="external" class="size-4"/> Opens {{ parse_url($link->url, PHP_URL_HOST) }}
        </p>
    @endif
</div>
<noscript>
    <p class="mt-6"><a href="{{ $goUrl }}" rel="nofollow" class="btn-download">Go to download</a></p>
</noscript>
