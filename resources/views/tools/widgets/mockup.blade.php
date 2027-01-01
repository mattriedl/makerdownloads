<div class="tool-box" data-tool="mockup">
    @include('tools.partials.dropzone', ['accept' => 'image/*,.svg', 'label' => 'Drop your design here or click to choose', 'hint' => 'A PNG or SVG with a transparent background looks best.'])
    <form data-options class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" onsubmit="return false">
        <div><label class="tool-label" for="mk-color">Shirt color</label><input id="mk-color" name="color" type="color" value="#f8fafc" class="h-10 w-20 cursor-pointer rounded border border-rule bg-raised"></div>
        <div><label class="tool-label" for="mk-scale">Design size</label><input id="mk-scale" name="scale" type="range" min="10" max="100" value="80"></div>
        <div>
            <label class="tool-label" for="mk-bg">Picture background</label>
            <select id="mk-bg" name="background" class="field"><option value="white">White</option><option value="transparent">Transparent</option></select>
        </div>
        <div class="flex flex-col justify-end gap-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="guide" checked> Show print area</label>
            <button type="button" data-center class="btn-quiet w-fit">Center left to right</button>
        </div>
    </form>
    <figure class="mx-auto mt-4 max-w-xl">
        <figcaption class="tool-label">Drag the design to move it</figcaption>
        <div class="tool-preview"><canvas data-preview class="block h-auto w-full touch-none"></canvas></div>
    </figure>
    <button type="button" data-download class="btn-download mt-3 text-base">Download mockup PNG</button>
</div>
