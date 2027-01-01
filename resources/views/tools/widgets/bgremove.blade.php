<div class="tool-box" data-tool="bgremove">
    @include('tools.partials.dropzone', ['accept' => 'image/png,image/jpeg,image/webp,image/gif,image/bmp', 'label' => 'Drop an image here or click to choose', 'hint' => 'Works best on logos, clip art and designs on a plain, solid background.'])
    <div data-workspace class="mt-5" hidden>
        <form data-options class="grid gap-4 sm:grid-cols-3" onsubmit="return false">
            <div>
                <p class="tool-label">Background color</p>
                <p class="flex items-center gap-2 text-sm"><span data-swatch class="stencil-swatch size-6"></span> <span data-color-text class="text-muted"></span></p>
                <p class="tool-hint">Picked from the edges. Click the picture to choose another.</p>
            </div>
            <div>
                <label class="tool-label" for="bg-tol">Tolerance <span class="text-muted" data-tolerance-value>12</span></label>
                <input id="bg-tol" name="tolerance" type="range" min="0" max="60" value="12">
                <p class="tool-hint">Higher removes colors further from the background color.</p>
            </div>
            <div>
                <label class="tool-label" for="bg-scope">Remove</label>
                <select id="bg-scope" name="scope" class="field"><option value="edges">Background touching the edges</option><option value="all">That color everywhere</option></select>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="soften" checked> Soften edges</label>
            </div>
        </form>
        <figure class="mt-4">
            <figcaption class="tool-label">Result (checkerboard = transparent)</figcaption>
            <div class="tool-preview cursor-crosshair" data-preview></div>
        </figure>
        <button type="button" data-download class="btn-download mt-3 text-base">Download PNG</button>
    </div>
</div>
