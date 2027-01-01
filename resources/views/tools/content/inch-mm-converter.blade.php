@if ($part === 'intro')
<p>Convert inches to millimeters and millimeters to inches, fractions included. Type 1 3/8 or 35 mm and get the exact value plus the nearest 1/16, 1/32 or 1/64 inch, with a fraction to mm chart below.</p>
@else
<h2 id="how-to-use">How to convert inches and mm</h2>
<ol>
<li><strong>Type in either box.</strong> The other updates as you type.</li>
<li><strong>Inches can be fractions:</strong> 3/4, 1 3/8, 1-3/8 and 1.375 all work.</li>
<li><strong>Pick the fraction size</strong> to round to. Tape measures usually go to 1/16 inch; calipers and machining work often use 1/64.</li>
</ol>

<h2 id="the-math">The math</h2>
<p>An inch is exactly 25.4 millimeters, so:</p>
<ul>
<li><strong>Inches to mm:</strong> multiply by 25.4. For example, 3/8 inch × 25.4 = 9.525 mm.</li>
<li><strong>mm to inches:</strong> divide by 25.4. For example, 6 mm ÷ 25.4 = 0.2362 inch, which is about 15/64 inch.</li>
</ul>
<p>Metric bits and sheet sizes rarely land exactly on a fraction, which is why the result shows how far the nearest fraction is from the real size. For a snug fit, use the exact millimeter value.</p>
<p>Setting up a cut? The <a href="{{ route('tools.show', 'feeds-and-speeds') }}">feeds and speeds calculator</a> works in either unit, and the <a href="{{ route('tools.show', 'box-maker') }}">box maker</a> takes sizes in inches or millimeters.</p>
@endif
