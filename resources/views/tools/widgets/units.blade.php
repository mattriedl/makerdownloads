<div class="tool-box" data-tool="units">
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="tool-label" for="un-mm">Millimeters</label><input id="un-mm" name="mm" type="number" step="any" class="field" placeholder="e.g. 25.4"></div>
        <div><label class="tool-label" for="un-in">Inches</label><input id="un-in" name="inch" type="text" inputmode="decimal" class="field" placeholder="e.g. 1 3/8 or 1.375"></div>
        <div>
            <label class="tool-label" for="un-den">Round fractions to</label>
            <select id="un-den" name="denominator" class="field"><option value="16">1/16 in</option><option value="32">1/32 in</option><option value="64" selected>1/64 in</option></select>
        </div>
    </div>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <p data-result class="mt-4 font-display text-xl font-semibold" aria-live="polite"></p>
    <div class="table-wrap mt-4 max-h-96 overflow-auto rounded-md border border-rule">
        <table class="w-full text-sm">
            <caption class="sr-only">Fractions of an inch in millimeters</caption>
            <thead class="sticky top-0 bg-raised"><tr><th class="px-3 py-2 text-left">Inches</th><th class="px-3 py-2 text-left">Decimal</th><th class="px-3 py-2 text-left">Millimeters</th></tr></thead>
            <tbody>
                @for ($i = 1; $i <= 64; $i++)
                    @php($g = 1)
                    @while ($i % ($g * 2) === 0 && $g < 64) @php($g *= 2) @endwhile
                    <tr class="border-t border-rule"><td class="px-3 py-1.5">{{ $i === 64 ? '1' : ($i / $g).'/'.(64 / $g) }}″</td><td class="px-3 py-1.5">{{ rtrim(rtrim(number_format($i / 64, 6, '.', ''), '0'), '.') }}</td><td class="px-3 py-1.5">{{ number_format($i / 64 * 25.4, 4) }}</td></tr>
                @endfor
            </tbody>
        </table>
    </div>
</div>
