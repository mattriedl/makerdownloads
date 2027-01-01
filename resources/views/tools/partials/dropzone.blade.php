{{-- $accept, $multiple (bool), $label, $hint --}}
<label data-drop class="tool-drop">
    <x-ui-icon name="download" class="size-8 rotate-180 text-brand"/>
    <span class="font-display text-lg font-semibold">{{ $label }}</span>
    <span class="text-sm text-muted">{{ $hint }}</span>
    <input type="file" accept="{{ $accept }}" @if (! empty($multiple)) multiple @endif class="sr-only">
</label>
<p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
<p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
<noscript><p class="mt-3 text-sm font-medium">This tool runs in your browser and needs JavaScript turned on.</p></noscript>
