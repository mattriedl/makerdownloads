@if ($part === 'intro')
<p>Make a finger-joint box for your laser cutter or CNC router. Enter the size and material thickness, and the generator draws every panel with interlocking fingers, ready to download as SVG or DXF.</p>
@else
<h2 id="how-to-use">How to make a laser cut box</h2>
<ol>
<li><strong>Choose units and whether your sizes are outside or inside.</strong> Inside sizes are handy when the box must hold something, such as a deck of cards.</li>
<li><strong>Enter width, depth, height and material thickness.</strong> Measure the sheet with calipers: 3 mm plywood is often a little thinner or thicker than its label.</li>
<li><strong>Set the finger width.</strong> The generator rounds it so each edge gets an odd number of fingers, which keeps the corners matching.</li>
<li><strong>Add your kerf</strong> if you know it, so joints fit snugly. The <a href="{{ route('tools.show', 'kerf-test') }}">kerf test</a> measures it in a couple of minutes.</li>
<li><strong>Download the SVG or DXF</strong> and cut. Each panel is laid out with a 5 mm gap; import at 100% scale.</li>
</ol>

<h2 id="how-it-fits">How the panels fit together</h2>
<ul>
<li><strong>The bottom and lid</strong> have fingers on all four edges and own the corners.</li>
<li><strong>The front and back</strong> have fingers on their side edges and slots along the bottom (and top, with a lid).</li>
<li><strong>The two sides</strong> have slots on every joined edge, so the front and back fingers slide into them.</li>
</ul>
<p>Untick "Closed box with a lid panel" for an open-top tray; the height then includes the bottom only.</p>

<h2 id="tips">Tips for a good fit</h2>
<ul>
<li><strong>Cut one corner first.</strong> Two small test panels with the same settings show whether the joint is too loose or too tight before you use a whole sheet.</li>
<li><strong>Too loose?</strong> Increase the kerf value a little. <strong>Too tight?</strong> Lower it.</li>
<li><strong>Kerf affects the outline too.</strong> The outside of each panel isn't widened, so a finished box comes out smaller by about one kerf width.</li>
</ul>
<p>Want ready-made boxes instead? Browse the <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a>, which include box designs, or read <a href="{{ route('blog.show', 'free-laser-cut-files') }}">where to find free laser cut files and how to use them</a>.</p>
@endif
