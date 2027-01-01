<div class="tool-box" data-tool="stl">
    @include('tools.partials.dropzone', ['accept' => '.stl,model/stl,application/sla', 'label' => 'Drop an STL file here or click to choose', 'hint' => 'Binary and text STL files work. Nothing is uploaded.'])
    <div data-workspace class="mt-5" hidden>
        <div class="tool-preview bg-white"><canvas data-preview class="block h-[420px] w-full touch-none" aria-label="3D model view"></canvas></div>
        <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted">Drag to turn the model; scroll to zoom.
            <button type="button" class="btn-quiet px-2 py-1" data-zoom="1.25">Zoom in</button>
            <button type="button" class="btn-quiet px-2 py-1" data-zoom="0.8">Zoom out</button>
            <button type="button" class="btn-quiet px-2 py-1" data-reset>Reset view</button>
        </p>
        <ul data-stats class="mt-3 list-disc space-y-1 pl-5 text-sm"></ul>
    </div>
</div>
