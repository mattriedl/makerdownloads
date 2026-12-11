{{-- "What you're downloading": the option's contents and the file that will arrive. --}}
@php($c = \App\Support\LinkContents::for($link))
<p class="{{ $class ?? 'mt-2 text-sm text-muted' }}">
    @if ($c['summary'])<span class="text-ink">{{ $c['files'] }} {{ $c['files'] === 1 ? 'file' : 'files' }}</span> ({{ $c['summary'] }}) ·@endif
    @if ($c['delivery'] === 'zip') arrives as one .zip file
    @elseif ($c['delivery'] === 'external') opens {{ parse_url($link->url, PHP_URL_HOST) }}
    @else arrives as {{ $c['delivered_as'] ?: 'a single file' }}
    @endif
    @if ($c['packed'] && array_diff($c['packed'], ['zip'])) · includes a {{ implode(' / ', array_map('strtoupper', array_diff($c['packed'], ['zip']))) }} archive (open with 7-Zip or Keka)@endif
</p>
