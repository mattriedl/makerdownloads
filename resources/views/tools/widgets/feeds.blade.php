<div class="tool-box" data-tool="feeds">
    <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
        <div>
            <label class="tool-label" for="fs-unit">Units</label>
            <select id="fs-unit" name="unit" class="field"><option value="mm">Metric (mm)</option><option value="in">Imperial (in)</option></select>
        </div>
        <fieldset class="sm:col-span-2">
            <legend class="tool-label">Work out</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="feed" checked> Feed rate from chip load</label>
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="chip"> Chip load from feed rate</label>
            </div>
        </fieldset>
        <div><label class="tool-label" for="fs-d">Bit diameter (<span data-unit>mm</span>)</label><input id="fs-d" name="diameter" type="number" min="0" step="any" value="6" class="field"></div>
        <div><label class="tool-label" for="fs-z">Flutes</label><input id="fs-z" name="flutes" type="number" min="1" step="1" value="2" class="field"></div>
        <div><label class="tool-label" for="fs-rpm">Spindle speed (RPM)</label><input id="fs-rpm" name="rpm" type="number" min="0" step="any" value="18000" class="field"></div>
        <div data-show-for="feed"><label class="tool-label" for="fs-cl">Chip load per tooth (<span data-unit>mm</span>)</label><input id="fs-cl" name="chipload" type="number" min="0" step="any" value="0.05" class="field"><p class="tool-hint">Use the value your bit maker lists for your material.</p></div>
        <div data-show-for="chip" hidden><label class="tool-label" for="fs-feed">Feed rate (<span data-unit>mm</span>/min)</label><input id="fs-feed" name="feed" type="number" min="0" step="any" value="1800" class="field"></div>
    </form>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <div data-result class="mt-4 space-y-1" aria-live="polite"></div>
</div>
