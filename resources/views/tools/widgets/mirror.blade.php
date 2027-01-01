<div class="tool-box" data-tool="mirror">
    @include('tools.partials.dropzone', ['accept' => 'image/*,.svg', 'label' => 'Drop an image or SVG here or click to choose', 'hint' => 'PNG, JPG, WEBP or SVG. SVG files stay vector.'])
    <div data-workspace class="mt-5" hidden>
        <form data-options class="flex flex-wrap items-end gap-5" onsubmit="return false">
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="flipH" checked> Mirror left to right</label>
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="flipV"> Flip upside down</label>
            <div>
                <label class="tool-label" for="mi-rot">Rotate</label>
                <select id="mi-rot" name="rotate" class="field w-36"><option value="0">No rotation</option><option value="90">90° clockwise</option><option value="180">180°</option><option value="270">90° counterclockwise</option></select>
            </div>
        </form>
        <figure class="mt-4">
            <figcaption class="tool-label">Preview</figcaption>
            <div class="tool-preview" data-preview></div>
        </figure>
        <button type="button" data-download class="btn-download mt-3 text-base">Download</button>
    </div>
</div>
