<div class="tool-box" data-tool="svg-dxf">
    @include('tools.partials.dropzone', ['accept' => '.svg,image/svg+xml', 'label' => 'Drop an SVG here or click to choose', 'hint' => 'Paths, shapes, groups and transforms are converted. Text needs turning into paths first.'])

    <div data-workspace class="mt-5" hidden>
        <p data-detected class="text-sm"></p>
        <ul data-notes class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted" hidden></ul>
        <form data-options class="mt-4 grid gap-4 sm:grid-cols-3" onsubmit="return false">
            <div>
                <label class="tool-label" for="sd-unit">DXF units</label>
                <select id="sd-unit" name="unit" class="field"><option value="mm">Millimeters</option><option value="in">Inches</option></select>
            </div>
            <div>
                <label class="tool-label" for="sd-layers">Layers</label>
                <select id="sd-layers" name="layers" class="field"><option value="one">All on one layer</option><option value="color">One layer per color</option></select>
            </div>
            <div>
                <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="resize"> Scale to a width of</label>
                <input name="width" type="number" min="0.01" step="any" class="field mt-1" aria-label="Width" disabled>
            </div>
        </form>
        <figure class="mt-4">
            <figcaption class="tool-label">DXF preview</figcaption>
            <div class="tool-preview bg-white p-1"><canvas data-preview class="block w-full"></canvas></div>
        </figure>
        <p data-stats class="mt-2 text-sm text-muted" aria-live="polite"></p>
        <button type="button" data-download class="btn-download mt-3 text-base">Download DXF</button>
    </div>
</div>
