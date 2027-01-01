@if ($part === 'intro')
<p>Check a G-code file before you send it to the machine. For 3D prints, step through it layer by layer; for CNC routers and lasers, see the whole toolpath from above, colored by depth.</p>
@else
<h2 id="how-to-use">How to preview G-code</h2>
<ol>
<li><strong>Drop the file</strong> above: .gcode from a slicer, or .nc, .ngc or .tap from CAM software.</li>
<li><strong>3D prints:</strong> move the layer slider. The current layer is orange, and the layers below it are faint blue.</li>
<li><strong>CNC and laser:</strong> the toolpath shows from above, blue for shallow moves and red for the deepest.</li>
<li><strong>Tick "Show travel moves"</strong> to see the moves where nothing is printed or cut.</li>
</ol>

<h2 id="what-to-check">What to look for</h2>
<ul>
<li><strong>Work area:</strong> the X, Y and Z ranges should fit your bed or stock, with the starting point where you expect it.</li>
<li><strong>First layer:</strong> for prints, make sure the first layer covers the whole footprint you expect.</li>
<li><strong>Depth:</strong> for CNC, the deepest (reddest) moves should match your stock thickness, so the bit doesn't cut into the spoilboard by surprise.</li>
<li><strong>Filament used:</strong> worked out from the file's E values, as a check against your slicer.</li>
</ul>
<p>The viewer draws straight moves and arcs (G0, G1, G2, G3) in millimeters or inches. It doesn't simulate acceleration, so it doesn't estimate time. Related tools: the <a href="{{ route('tools.show', 'stl-viewer') }}">STL viewer</a>, the <a href="{{ route('tools.show', 'feeds-and-speeds') }}">feeds and speeds calculator</a> and our <a href="{{ route('categories.show', 'cnc-models') }}">free CNC models</a>.</p>
@endif
