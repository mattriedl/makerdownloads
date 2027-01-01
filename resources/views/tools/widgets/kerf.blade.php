<div class="tool-box" data-tool="kerf">
    <form data-options class="grid gap-4 sm:grid-cols-3" onsubmit="return false">
        <div><label class="tool-label" for="kf-sq">Test square size (mm)</label><input id="kf-sq" name="square" type="number" min="5" step="any" value="20" class="field"></div>
        <div><label class="tool-label" for="kf-t">Material thickness (mm)</label><input id="kf-t" name="thickness" type="number" min="0.5" step="any" value="3" class="field"></div>
        <div><label class="tool-label" for="kf-m">Measured square, after cutting (mm)</label><input id="kf-m" name="measured" type="number" min="0" step="any" class="field" placeholder="e.g. 19.82"></div>
    </form>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <p data-result class="mt-3 font-display text-xl font-semibold" aria-live="polite"></p>
    <figure class="mt-4">
        <figcaption class="tool-label">Test file</figcaption>
        <div class="tool-preview bg-white p-1"><canvas data-preview class="block w-full"></canvas></div>
    </figure>
    <p data-slots class="mt-2 text-sm text-muted"></p>
    <div class="mt-3 flex flex-wrap gap-3">
        <button type="button" data-download-svg class="btn-download text-base">Download SVG</button>
        <button type="button" data-download-dxf class="btn-quiet">Download DXF</button>
    </div>
</div>
