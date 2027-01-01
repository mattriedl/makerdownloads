<div class="tool-box" data-tool="box">
    <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
        <div>
            <label class="tool-label" for="bx-unit">Units</label>
            <select id="bx-unit" name="unit" class="field"><option value="mm">Millimeters</option><option value="in">Inches</option></select>
        </div>
        <div>
            <label class="tool-label" for="bx-measure">Sizes are</label>
            <select id="bx-measure" name="measure" class="field"><option value="outside">Outside</option><option value="inside">Inside</option></select>
        </div>
        <div class="flex items-end pb-2">
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="lid" checked> Closed box with a lid panel</label>
        </div>
        <div><label class="tool-label" for="bx-w">Width</label><input id="bx-w" name="width" type="number" min="0" step="any" value="120" class="field"></div>
        <div><label class="tool-label" for="bx-d">Depth</label><input id="bx-d" name="depth" type="number" min="0" step="any" value="80" class="field"></div>
        <div><label class="tool-label" for="bx-h">Height</label><input id="bx-h" name="height" type="number" min="0" step="any" value="60" class="field"></div>
        <div><label class="tool-label" for="bx-t">Material thickness</label><input id="bx-t" name="thickness" type="number" min="0" step="any" value="3" class="field"></div>
        <div><label class="tool-label" for="bx-f">Finger width (about)</label><input id="bx-f" name="finger" type="number" min="0" step="any" value="10" class="field"><p class="tool-hint">Rounded so each edge gets an odd number of fingers.</p></div>
        <div><label class="tool-label" for="bx-k">Kerf</label><input id="bx-k" name="kerf" type="number" min="0" step="any" value="0" class="field"><p class="tool-hint">Fingers grow by this much for a snug fit. Find it with the <a href="{{ route('tools.show', 'kerf-test') }}" class="text-brand underline">kerf test</a>.</p></div>
    </form>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <figure class="mt-4">
        <figcaption class="tool-label">Panels <span data-info class="font-normal text-muted"></span></figcaption>
        <div class="tool-preview bg-white p-1"><canvas data-preview class="block w-full"></canvas></div>
    </figure>
    <div class="mt-3 flex flex-wrap gap-3">
        <button type="button" data-download-svg class="btn-download text-base">Download SVG</button>
        <button type="button" data-download-dxf class="btn-quiet">Download DXF</button>
    </div>
</div>
