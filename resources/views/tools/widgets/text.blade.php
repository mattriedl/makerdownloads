<div class="tool-box" data-tool="text">
    <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="tool-label" for="tx-text">Your text</label>
            <textarea id="tx-text" name="text" rows="2" class="field" maxlength="300">Hello Maker</textarea>
        </div>
        <div>
            <label class="tool-label" for="tx-font">Font</label>
            <select id="tx-font" name="font" class="field">
                <optgroup label="Script">
                    <option value="pacifico">Pacifico</option>
                    <option value="great-vibes">Great Vibes</option>
                    <option value="sacramento">Sacramento</option>
                    <option value="dancing-script">Dancing Script (bold)</option>
                    <option value="lobster">Lobster</option>
                </optgroup>
                <optgroup label="Bold and display">
                    <option value="bebas-neue">Bebas Neue</option>
                    <option value="anton">Anton</option>
                    <option value="alfa-slab-one">Alfa Slab One</option>
                    <option value="permanent-marker">Permanent Marker</option>
                </optgroup>
                <optgroup label="Stencil">
                    <option value="stardos-stencil">Stardos Stencil (bold)</option>
                </optgroup>
            </select>
        </div>
        <div>
            <label class="tool-label" for="tx-w">Finished width</label>
            <div class="flex gap-2">
                <input id="tx-w" name="outWidth" type="number" min="1" step="any" value="200" class="field">
                <select name="outUnit" class="field w-24" aria-label="Unit"><option value="mm">mm</option><option value="in">in</option></select>
            </div>
            <p class="tool-hint" data-info></p>
        </div>
        <div>
            <label class="tool-label" for="tx-align">Align lines</label>
            <select id="tx-align" name="align" class="field"><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select>
        </div>
        <div><label class="tool-label" for="tx-sp">Letter spacing</label><input id="tx-sp" name="spacing" type="range" min="-10" max="40" value="0"></div>
        <div><label class="tool-label" for="tx-lh">Line spacing</label><input id="tx-lh" name="lineHeight" type="range" min="70" max="200" value="110"></div>
        <div class="flex items-end pb-2">
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="weld" checked> Weld overlapping letters into one shape</label>
        </div>
    </form>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <div class="tool-preview mt-4 bg-white p-4" data-preview></div>
    <div class="mt-3 flex flex-wrap gap-3">
        <button type="button" data-download-svg class="btn-download text-base">Download SVG</button>
        <button type="button" data-download-dxf class="btn-quiet">Download DXF</button>
    </div>
    <p class="mt-3 text-xs text-muted">Fonts: Pacifico, Great Vibes, Sacramento, Dancing Script, Lobster, Bebas Neue, Anton, Alfa Slab One and Stardos Stencil are under the SIL Open Font License; Permanent Marker is under the Apache License 2.0. All allow commercial use.</p>
</div>
