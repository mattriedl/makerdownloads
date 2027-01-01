<div class="tool-box" data-tool="dpi">
    @include('tools.partials.dropzone', ['accept' => 'image/png,image/jpeg,image/webp,image/gif,image/bmp', 'label' => 'Drop a PNG or JPG here or click to choose', 'hint' => 'See its size and DPI, then change either one.'])

    <div data-workspace class="mt-5" hidden>
        <ul data-current class="list-disc space-y-1 pl-5 text-sm"></ul>
        <form data-options class="mt-4 grid gap-4 sm:grid-cols-2" onsubmit="return false">
            <fieldset class="sm:col-span-2">
                <legend class="tool-label">What to do</legend>
                <div class="flex flex-col gap-2 text-sm">
                    <label class="flex items-start gap-2"><input type="radio" name="action" value="set" checked class="mt-1"> <span><strong>Change the DPI only.</strong> Pixels stay exactly the same; the print size changes.</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="action" value="resize" class="mt-1"> <span><strong>Resize to a print size.</strong> Pixels are added or removed to fit the size at this DPI.</span></label>
                </div>
            </fieldset>
            <div>
                <label class="tool-label" for="dp-dpi">DPI</label>
                <input id="dp-dpi" name="dpi" type="number" min="1" max="65535" value="300" class="field">
                <p class="mt-2 flex gap-2">
                    <button type="button" class="btn-quiet px-2 py-1" data-dpi="150">150</button>
                    <button type="button" class="btn-quiet px-2 py-1" data-dpi="300">300</button>
                    <button type="button" class="btn-quiet px-2 py-1" data-dpi="600">600</button>
                </p>
            </div>
            <div>
                <label class="tool-label" for="dp-format">Save as</label>
                <select id="dp-format" name="format" class="field"><option value="same">Same type as the original (PNG or JPG)</option><option value="png">PNG</option><option value="jpg">JPG</option></select>
            </div>
            <div class="sm:col-span-2" data-show-for="resize" hidden>
                <label class="tool-label" for="dp-pw">Print size</label>
                <div class="flex flex-wrap items-center gap-2">
                    <input id="dp-pw" name="printWidth" type="number" min="0.01" step="any" class="field w-28" aria-label="Print width">
                    <span class="text-muted">×</span>
                    <input name="printHeight" type="number" min="0.01" step="any" class="field w-28" aria-label="Print height">
                    <select name="printUnit" class="field w-24" aria-label="Unit"><option value="in">in</option><option value="cm">cm</option><option value="mm">mm</option></select>
                </div>
            </div>
        </form>
        <p data-result class="mt-4 font-medium" aria-live="polite"></p>
        <p data-warning class="stencil-warn" hidden></p>
        <button type="button" data-download class="btn-download mt-3 text-base">Download</button>
    </div>
</div>
