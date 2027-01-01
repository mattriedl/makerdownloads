@if ($part === 'intro')
<p>Find out what a 3D print really costs. Enter the filament your slicer says it uses, the spool price and the print time, and see the material and electricity cost, with filament length and weight converted for you.</p>
@else
<h2 id="how-to-use">How to work out a print's cost</h2>
<ol>
<li><strong>Slice the model</strong> and note the filament used (grams or meters) and the estimated print time.</li>
<li><strong>Choose the material and diameter.</strong> The density fills in with a typical value; change it to the one on your spool's data sheet if you have it.</li>
<li><strong>Enter the spool price and weight</strong>, the print time, your printer's power draw and your electricity price.</li>
</ol>

<h2 id="how-it-works">How the numbers are worked out</h2>
<ul>
<li><strong>Weight from length:</strong> the filament's cross-section area × length × density. One meter of 1.75 mm filament holds about 2.4 cm³ of plastic, so a meter of PLA at 1.24 g/cm³ weighs about 3 g.</li>
<li><strong>Material cost:</strong> grams used ÷ spool weight × spool price.</li>
<li><strong>Electricity:</strong> power draw in kW × hours × price per kWh. The bed heater usually draws the most at the start, so a plug-in power meter gives the most accurate average.</li>
</ul>
<p>The densities listed are typical figures; brands and blends vary, so your spool's data sheet is the best source. Failed prints, supports and purge lines use filament too, so many makers add a margin when pricing prints for others.</p>
<p>Choosing a material? Compare <a href="{{ route('blog.show', 'pla-vs-petg') }}">PLA vs PETG</a> and <a href="{{ route('blog.show', 'pla-vs-abs') }}">PLA vs ABS</a>, then find something to print in our <a href="{{ route('categories.show', 'tabletop-miniatures') }}">free 3D printable miniatures</a>.</p>
@endif
