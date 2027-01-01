{{-- $output: 'svg' or 'dxf' (which button leads) --}}
<div class="tool-box" data-tool="trace">
    @include('tools.partials.dropzone', ['accept' => 'image/png,image/jpeg,image/webp,image/gif,image/bmp', 'label' => 'Drop a PNG or JPG here or click to choose', 'hint' => 'Logos, silhouettes and line art trace best.'])

    <div data-workspace class="mt-5" hidden>
        <form data-options class="grid gap-4 sm:grid-cols-2" onsubmit="return false">
            <fieldset class="sm:col-span-2">
                <legend class="tool-label">Trace as</legend>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="mode" value="bw" checked> Black and white (for cutting)</label>
                    <label class="flex items-center gap-2"><input type="radio" name="mode" value="color"> Color layers</label>
                </div>
            </fieldset>
            <div data-show-for="bw">
                <label class="tool-label" for="tr-threshold">Threshold <span class="text-muted" data-value-of="threshold"></span></label>
                <input id="tr-threshold" name="threshold" type="range" min="1" max="254" value="128">
                <p class="tool-hint">Higher makes more of the picture count as dark.</p>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="invert"> Invert (trace the light parts instead)</label>
            </div>
            <div data-show-for="color" hidden>
                <label class="tool-label" for="tr-colors">Colors <span class="text-muted" data-value-of="colors"></span></label>
                <input id="tr-colors" name="colors" type="range" min="2" max="16" value="6">
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="dropWhite" checked> Leave out the white background</label>
            </div>
            <div>
                <label class="tool-label" for="tr-speckle">Ignore specks smaller than <span class="text-muted" data-value-of="speckle"></span></label>
                <input id="tr-speckle" name="speckle" type="range" min="0" max="100" value="8">
            </div>
            <div>
                <label class="tool-label" for="tr-smoothing">Smoothing <span class="text-muted" data-value-of="smoothing"></span></label>
                <input id="tr-smoothing" name="smoothing" type="range" min="0.5" max="5" step="0.5" value="1">
                <p class="tool-hint">Higher gives fewer points and rounder curves.</p>
            </div>
            <div>
                <label class="tool-label" for="tr-blur">Soften rough edges <span class="text-muted" data-value-of="blur"></span></label>
                <input id="tr-blur" name="blur" type="range" min="0" max="5" value="0">
            </div>
            <div class="sm:col-span-2">
                <label class="tool-label" for="tr-width">Finished width</label>
                <div class="flex flex-wrap items-center gap-2">
                    <input id="tr-width" name="outWidth" type="number" min="0.1" step="any" class="field w-32">
                    <select name="outUnit" class="field w-24" aria-label="Unit"><option value="mm">mm</option><option value="in">in</option></select>
                    <span data-out-height class="text-sm text-muted"></span>
                </div>
                <p class="tool-hint">Pictures have no real size, so set the size you'll cut. Both the SVG and the DXF use it.</p>
            </div>
        </form>

        <div class="mt-5 grid gap-4 md:grid-cols-2">
            <figure>
                <figcaption class="tool-label">Your image</figcaption>
                <div class="tool-preview"><img data-original alt="The image you chose" hidden></div>
            </figure>
            <figure>
                <figcaption class="tool-label">Traced result <span data-busy class="text-muted" hidden>(tracing…)</span></figcaption>
                <div class="tool-preview bg-white" data-preview></div>
            </figure>
        </div>
        <p data-stats class="mt-2 text-sm text-muted" aria-live="polite"></p>
        <div data-output class="mt-3 flex flex-wrap gap-3" hidden>
            @if (($output ?? 'svg') === 'dxf')
                <button type="button" data-download-dxf class="btn-download text-base">Download DXF</button>
                <button type="button" data-download-svg class="btn-quiet">Download SVG</button>
            @else
                <button type="button" data-download-svg class="btn-download text-base">Download SVG</button>
                <button type="button" data-download-dxf class="btn-quiet">Download DXF</button>
            @endif
        </div>
    </div>
</div>
