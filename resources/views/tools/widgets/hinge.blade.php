<div class="tool-box" data-tool="hinge">
    <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
        <div>
            <label class="tool-label" for="lh-unit">Units</label>
            <select id="lh-unit" name="unit" class="field"><option value="mm">Millimeters</option><option value="in">Inches</option></select>
        </div>
        <div><label class="tool-label" for="lh-w">Hinge width (along the cuts)</label><input id="lh-w" name="width" type="number" min="0" step="any" value="100" class="field"></div>
        <div><label class="tool-label" for="lh-l">Hinge length (the part that bends)</label><input id="lh-l" name="bendLength" type="number" min="0" step="any" value="40" class="field"></div>
        <div><label class="tool-label" for="lh-c">Cut length</label><input id="lh-c" name="cut" type="number" min="0" step="any" value="20" class="field"></div>
        <div><label class="tool-label" for="lh-b">Bridge between cuts</label><input id="lh-b" name="bridge" type="number" min="0" step="any" value="4" class="field"></div>
        <div><label class="tool-label" for="lh-s">Spacing between rows</label><input id="lh-s" name="spacing" type="number" min="0" step="any" value="1.5" class="field"></div>
        <div>
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="outline" checked> Add an outline with a margin of</label>
            <input name="margin" type="number" min="0" step="any" value="10" class="field mt-1" aria-label="Margin">
        </div>
    </form>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <figure class="mt-4">
        <figcaption class="tool-label">Pattern <span data-info class="font-normal text-muted"></span></figcaption>
        <div class="tool-preview bg-white p-1"><canvas data-preview class="block w-full"></canvas></div>
    </figure>
    <div class="mt-3 flex flex-wrap gap-3">
        <button type="button" data-download-svg class="btn-download text-base">Download SVG</button>
        <button type="button" data-download-dxf class="btn-quiet">Download DXF</button>
    </div>
</div>
