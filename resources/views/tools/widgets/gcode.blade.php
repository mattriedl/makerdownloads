<div class="tool-box" data-tool="gcode">
    @include('tools.partials.dropzone', ['accept' => '.gcode,.gco,.g,.nc,.ngc,.tap,.cnc,text/plain', 'label' => 'Drop a G-code file here or click to choose', 'hint' => 'From slicers like Cura, PrusaSlicer or Bambu Studio, or CAM programs for CNC and lasers.'])
    <div data-workspace class="mt-5" hidden>
        <div class="flex flex-wrap items-center gap-4">
            <div class="grow" data-print-only>
                <label class="tool-label" for="gc-layer"><span data-layer-label></span></label>
                <input id="gc-layer" name="layer" type="range" min="0" max="0" value="0" class="w-full" style="accent-color: var(--c-brand)">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="travel"> Show travel moves</label>
        </div>
        <div class="tool-preview mt-3 bg-white"><canvas data-preview class="block w-full" aria-label="Toolpath seen from above"></canvas></div>
        <ul data-stats class="mt-3 list-disc space-y-1 pl-5 text-sm"></ul>
    </div>
</div>
