@if ($part === 'intro')
<p>Find the kerf of your laser cutter or CNC router, the width of material each cut removes. Cut the free test file, measure the square, and the calculator tells you the kerf to use for tight-fitting joints.</p>
@else
<h2 id="how-to-use">How to measure kerf</h2>
<ol>
<li><strong>Set the square size and your material thickness</strong>, then download the test file. Import it at 100% scale.</li>
<li><strong>Cut it</strong> with the same material, power, speed and focus you'll use for the project.</li>
<li><strong>Measure the square</strong> with calipers, across the middle, and type the result. The calculator shows your kerf.</li>
<li><strong>Try the slots.</strong> Slide an offcut of the same sheet into each slot of the comb. The slots go from 0.3 mm narrower to 0.3 mm wider than the thickness you entered, in 0.1 mm steps, left to right; the one that holds snugly shows the slot width for a press fit.</li>
</ol>

<h2 id="why-it-matters">Why kerf matters</h2>
<p>A laser beam or router bit has width, so every cut edge moves half the kerf into the material. An outside part comes out smaller than drawn, and a hole or slot comes out bigger. For engraving or loose-fitting parts that doesn't matter, but for finger joints, inlays and press-fit slots a few tenths of a millimeter decide whether parts hold together.</p>
<p>Enter the kerf you find in the <a href="{{ route('tools.show', 'box-maker') }}">box maker</a> so its fingers come out the right size. Kerf changes with the material, thickness, power, speed and focus, so test again when any of them change.</p>
@endif
