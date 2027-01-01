<div class="tool-box" data-tool="svg-raster">
    @include('tools.partials.dropzone', ['accept' => '.svg,image/svg+xml', 'label' => 'Drop an SVG here or click to choose', 'hint' => 'The picture is drawn at the size you choose, so it stays sharp.'])

    <div data-workspace class="mt-5" hidden>
        <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
            <div>
                <label class="tool-label" for="sr-format">Save as</label>
                <select id="sr-format" name="format" class="field"><option value="png">PNG</option><option value="jpg">JPG</option><option value="webp">WEBP</option></select>
            </div>
            <div>
                <label class="tool-label" for="sr-width">Size in pixels</label>
                <div class="flex items-center gap-2">
                    <input id="sr-width" name="width" type="number" min="1" max="12000" class="field" aria-label="Width in pixels">
                    <span class="text-muted">×</span>
                    <input name="height" type="number" min="1" max="12000" class="field" aria-label="Height in pixels">
                </div>
                <p class="mt-2 flex gap-2">
                    <button type="button" class="btn-quiet px-2 py-1" data-scale="1">1×</button>
                    <button type="button" class="btn-quiet px-2 py-1" data-scale="2">2×</button>
                    <button type="button" class="btn-quiet px-2 py-1" data-scale="4">4×</button>
                </p>
            </div>
            <div>
                <label class="tool-label" for="sr-dpi">Print DPI saved in the file</label>
                <input id="sr-dpi" name="dpi" type="number" min="1" max="65535" value="300" class="field">
                <p data-print-size class="tool-hint"></p>
            </div>
            <div>
                <label class="tool-label" for="sr-bg">Background</label>
                <select id="sr-bg" name="background" class="field"><option value="transparent">Transparent</option><option value="white">White</option><option value="custom">Other color</option></select>
                <input name="bgColor" type="color" value="#000000" data-show-for-bg class="mt-2 h-10 w-20 cursor-pointer rounded border border-rule bg-raised" aria-label="Background color" hidden>
            </div>
            <div data-lossy-only hidden>
                <label class="tool-label" for="sr-quality">Quality</label>
                <input id="sr-quality" name="quality" type="range" min="40" max="100" value="92">
            </div>
        </form>
        <figure class="mt-4">
            <figcaption class="tool-label">Preview <span data-info class="font-normal text-muted"></span></figcaption>
            <div class="tool-preview"><img data-preview alt="Preview of the converted image"></div>
        </figure>
        <button type="button" data-download class="btn-download mt-3 text-base">Download</button>
    </div>
</div>
