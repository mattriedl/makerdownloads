@if ($part === 'intro')
<p>Turn a name, quote or label into a cut-ready SVG or DXF. Pick a script, bold or stencil font, weld joined script letters into one shape, set the finished size and download it for your Cricut, laser or CNC.</p>
@else
<h2 id="how-to-use">How to turn text into an SVG</h2>
<ol>
<li><strong>Type your text.</strong> Press Enter for a second line.</li>
<li><strong>Pick a font.</strong> The preview shows the real outlines you'll download.</li>
<li><strong>Set the finished width</strong> in millimeters or inches; the height follows.</li>
<li><strong>Keep "Weld" on for script fonts</strong> so touching letters become one piece, then download the SVG or DXF.</li>
</ol>

<h2 id="choosing-a-font">Choosing a font for cutting</h2>
<ul>
<li><strong>Script fonts</strong> (Pacifico, Great Vibes, Sacramento, Dancing Script, Lobster) suit names and signs. Thin scripts like Great Vibes and Sacramento need to be cut larger so their fine strokes survive.</li>
<li><strong>Bold fonts</strong> (Bebas Neue, Anton, Alfa Slab One) are easy to weed in vinyl and strong when cut from wood.</li>
<li><strong>Stencil font</strong> (Stardos Stencil) keeps the centers of letters like O and A attached, for paint stencils.</li>
</ul>

<h2 id="weld">Why weld?</h2>
<p>Script letters overlap where they join. Without welding, each letter is a separate outline, and a cutter slices through every join. Welding merges the letters into one outline that follows the outside edge. It works by drawing the text at high resolution and tracing it, so curves stay smooth; turn it off to get each letter's original outline exactly, for engraving or for spacing letters apart.</p>
<p>All fonts here allow commercial use: nine are under the SIL Open Font License and Permanent Marker is under the Apache License 2.0. For layered or painted signs, try the <a href="{{ route('tools.show', 'stencil-maker') }}">stencil maker</a>, and browse <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a> for ready-made signs.</p>
@endif
