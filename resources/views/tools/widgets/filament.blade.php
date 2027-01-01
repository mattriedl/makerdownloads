<div class="tool-box" data-tool="filament">
    <form data-options class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" onsubmit="return false">
        <div>
            <label class="tool-label" for="fc-mat">Material</label>
            <select id="fc-mat" name="material" class="field">
                <option value="1.24">PLA (about 1.24 g/cm³)</option>
                <option value="1.27">PETG (about 1.27 g/cm³)</option>
                <option value="1.04">ABS (about 1.04 g/cm³)</option>
                <option value="1.07">ASA (about 1.07 g/cm³)</option>
                <option value="1.21">TPU (about 1.21 g/cm³)</option>
                <option value="custom">Other (type the density)</option>
            </select>
        </div>
        <div><label class="tool-label" for="fc-rho">Density (g/cm³)</label><input id="fc-rho" name="density" type="number" min="0.1" step="any" value="1.24" class="field"><p class="tool-hint">The spool's data sheet gives the exact figure.</p></div>
        <div>
            <label class="tool-label" for="fc-dia">Filament diameter</label>
            <select id="fc-dia" name="diameter" class="field"><option value="1.75">1.75 mm</option><option value="2.85">2.85 mm</option><option value="3">3.00 mm</option></select>
        </div>
        <div>
            <label class="tool-label" for="fc-amt">Filament used (from your slicer)</label>
            <div class="flex gap-2">
                <input id="fc-amt" name="amount" type="number" min="0" step="any" value="50" class="field">
                <select name="amountUnit" class="field w-28" aria-label="Unit"><option value="g">grams</option><option value="m">meters</option></select>
            </div>
        </div>
        <div><label class="tool-label" for="fc-price">Spool price</label><input id="fc-price" name="spoolPrice" type="number" min="0" step="any" value="20" class="field"></div>
        <div><label class="tool-label" for="fc-sg">Spool weight (g)</label><input id="fc-sg" name="spoolGrams" type="number" min="1" step="any" value="1000" class="field"></div>
        <div><label class="tool-label" for="fc-h">Print time (hours)</label><input id="fc-h" name="hours" type="number" min="0" step="any" value="3" class="field"></div>
        <div><label class="tool-label" for="fc-w">Printer power draw (watts)</label><input id="fc-w" name="watts" type="number" min="0" step="any" value="120" class="field"><p class="tool-hint">An average while printing; a plug-in power meter measures it.</p></div>
        <div><label class="tool-label" for="fc-kwh">Electricity price per kWh</label><input id="fc-kwh" name="kwhPrice" type="number" min="0" step="any" value="0.15" class="field"></div>
    </form>
    <p data-loading class="mt-3 text-sm text-muted">Loading the tool…</p>
    <p data-error class="tool-error mt-3 text-sm font-medium" role="alert" hidden></p>
    <div data-result class="mt-4 space-y-1" aria-live="polite"></div>
</div>
