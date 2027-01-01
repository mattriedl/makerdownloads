<div class="tool-box" data-tool="convert">
    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <div>
            <label class="tool-label" for="cv-format">Convert to</label>
            <select id="cv-format" name="format" class="field">
                <option value="png">PNG (keeps transparency)</option>
                <option value="jpg">JPG (smallest for photos)</option>
                <option value="webp">WEBP (small, for websites)</option>
            </select>
        </div>
        <div data-lossy-only hidden>
            <label class="tool-label" for="cv-quality">Quality <span data-quality-value class="text-muted"></span></label>
            <input id="cv-quality" name="quality" type="range" min="40" max="100" value="90">
        </div>
        <div data-jpg-only hidden>
            <label class="tool-label" for="cv-bg">Fill transparent areas with</label>
            <input id="cv-bg" name="background" type="color" value="#ffffff" class="h-10 w-20 cursor-pointer rounded border border-rule bg-raised">
        </div>
    </div>
    @include('tools.partials.dropzone', ['accept' => 'image/*,.svg', 'multiple' => true, 'label' => 'Drop images here or click to choose', 'hint' => 'PNG, JPG, WEBP, GIF, BMP, AVIF or SVG. Up to 50 at a time.'])
    <ul data-results class="mt-4" aria-live="polite"></ul>
    <button type="button" data-zip class="btn-download mt-3 text-base" hidden>Download all as ZIP</button>
</div>
