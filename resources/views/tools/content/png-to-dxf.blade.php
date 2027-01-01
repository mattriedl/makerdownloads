@if ($part === 'intro')
<p>Convert a PNG or JPG into a DXF file for your laser cutter, CNC router or plasma table. The tool traces the picture into closed outlines and saves them at the exact width you want to cut.</p>
@else
<h2 id="how-to-use">How to convert PNG to DXF</h2>
<ol>
<li><strong>Drop your image</strong> above. High-contrast art, like a black design on white, gives the cleanest outlines.</li>
<li><strong>Tune the trace.</strong> Move the threshold until every part you want to cut is solid black in the preview. Raise "Ignore specks" to drop dust and noise, and raise smoothing for rounder curves with fewer points.</li>
<li><strong>Enter the finished width</strong> in millimeters or inches. A picture has no real size, so this sets how big the part will cut. The height follows automatically.</li>
<li><strong>Download the DXF</strong> and import it into your laser, CAM or CAD program.</li>
</ol>

<h2 id="what-you-get">What the DXF contains</h2>
<ul>
<li><strong>Closed polylines.</strong> Each shape, and each hole inside it, becomes its own closed outline, ready to cut.</li>
<li><strong>Real units.</strong> The file says whether it's in millimeters or inches, so most programs import it at the right size. If yours asks, choose the same unit you picked here.</li>
<li><strong>A widely read format.</strong> It's saved as an AutoCAD R12 DXF, the older, simpler version that laser, CNC, plasma and CAD programs import most reliably.</li>
<li><strong>Color layers.</strong> In color mode, each color gets its own DXF layer, so you can set different cut or engrave settings for each.</li>
</ul>

<h2 id="tips">Tips for a clean cut</h2>
<ul>
<li><strong>Watch for loose pieces.</strong> The middle of a letter like O or a closed shape cuts free and drops out. That's fine for an inlay, but for a stencil or sign you may want the <a href="{{ route('tools.show', 'stencil-maker') }}">stencil maker</a>, which adds bridges to hold those pieces.</li>
<li><strong>Check tiny details.</strong> Lines thinner than your laser beam or router bit won't survive. Raise smoothing or "Ignore specks", or make the part bigger.</li>
<li><strong>Start from a vector if you can.</strong> If the design also comes as an SVG, the <a href="{{ route('tools.show', 'svg-to-dxf') }}">SVG to DXF converter</a> keeps the designer's exact curves with no tracing at all.</li>
</ul>
<p>For a deeper look at tracing in Inkscape and LightBurn, read <a href="{{ route('blog.show', 'png-to-dxf') }}">PNG to DXF: how to convert an image for laser and CNC</a>. New to the format? <a href="{{ route('blog.show', 'what-is-a-dxf-file') }}">What is a DXF file?</a> explains what it stores and which programs open it.</p>
@endif
