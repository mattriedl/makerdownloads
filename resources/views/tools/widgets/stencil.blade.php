<div class="tool-box" data-tool="stencil">
    @include('tools.partials.dropzone', ['accept' => 'image/png,image/jpeg,image/webp,image/gif,image/bmp', 'label' => 'Drop a photo here or click to choose', 'hint' => 'Faces, pets and objects with clear light and shadow work best.'])

    <div data-workspace class="mt-5" hidden>
        <form data-options class="grid gap-4 sm:grid-cols-2" onsubmit="return false">
            <fieldset class="sm:col-span-2">
                <legend class="tool-label">Make</legend>
                <div class="flex flex-col gap-2 text-sm sm:flex-row sm:gap-6">
                    <label class="flex items-start gap-2"><input type="radio" name="style" value="stencil" checked class="mt-1"> <span><strong>Spray-paint stencils:</strong> openings cut in a sheet, one sheet per tone.</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="style" value="stack" class="mt-1"> <span><strong>Stacked layers:</strong> solid pieces to cut and glue on top of each other.</span></label>
                </div>
            </fieldset>
            <div>
                <label class="tool-label" for="st-tones">Tones <span class="text-muted" data-value-of="tones"></span></label>
                <input id="st-tones" name="tones" type="range" min="2" max="6" value="3">
                <p class="tool-hint" data-tones-note></p>
            </div>
            <div>
                <label class="tool-label" for="st-detail">Detail <span class="text-muted" data-value-of="detail"></span></label>
                <input id="st-detail" name="detail" type="range" min="0" max="6" value="4">
                <p class="tool-hint">Lower is easier to cut; higher keeps finer lines.</p>
            </div>
            <div>
                <label class="tool-label" for="st-balance">Split tones by</label>
                <select id="st-balance" name="balance" class="field">
                    <option value="balanced">Equal area per tone</option>
                    <option value="even">Even brightness steps</option>
                </select>
            </div>
            <div>
                <label class="tool-label" for="st-speckle">Ignore specks smaller than <span class="text-muted"><span data-value-of="speckle"></span> mm</span></label>
                <input id="st-speckle" name="speckle" type="range" min="0" max="10" step="0.5" value="2">
            </div>
            <div data-show-for="stencil">
                <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="bridges" checked> Add bridges to hold loose pieces</label>
                <label class="tool-label mt-2" for="st-bridge">Bridge width (mm)</label>
                <input id="st-bridge" name="bridgeMm" type="number" min="0.5" max="10" step="0.5" value="2" class="field w-28">
            </div>
            <div>
                <label class="tool-label" for="st-width">Artwork width</label>
                <div class="flex items-center gap-2">
                    <input id="st-width" name="outWidth" type="number" min="1" step="any" value="300" class="field w-28">
                    <select name="outUnit" class="field w-24" aria-label="Unit"><option value="mm">mm</option><option value="in">in</option></select>
                </div>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="border" checked> Sheet border and registration holes</label>
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="invert"> Swap light and dark</label>
            </div>
        </form>

        <div class="mt-5 grid gap-4 md:grid-cols-2">
            <figure>
                <figcaption class="tool-label">Your photo</figcaption>
                <div class="tool-preview"><img data-original alt="The photo you chose"></div>
            </figure>
            <figure>
                <figcaption class="tool-label">Painted result <span data-busy class="text-muted" hidden>(working…)</span></figcaption>
                <div class="tool-preview" data-composite></div>
            </figure>
        </div>

        <div data-results class="mt-5" hidden>
            <p data-summary class="text-sm" aria-live="polite"></p>
            <ol data-layer-list class="mt-3 space-y-3"></ol>
            <button type="button" data-download-zip class="btn-download mt-4 text-base">Download all layers (ZIP)</button>
        </div>
    </div>
</div>
