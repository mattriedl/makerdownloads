@if ($part === 'intro')
<p>Turn a PNG or JPG into an SVG cut file for Cricut, vinyl cutters and lasers. The tool traces the picture into smooth vector shapes you can resize without blurring, in black and white for cutting or in color layers.</p>
@else
<h2 id="how-to-use">How to convert PNG to SVG</h2>
<ol>
<li><strong>Drop your image</strong> in the box above. PNG works best; JPG, WEBP, GIF and BMP also work.</li>
<li><strong>Pick a mode.</strong> Black and white gives one cut layer, which is what most vinyl and laser projects need. Color layers gives one shape group per color, for layered vinyl or print-then-cut.</li>
<li><strong>Adjust until the preview looks clean.</strong> Move the threshold until the shapes you want are solid, raise "Ignore specks" to drop stray dots, and raise smoothing if edges look jagged.</li>
<li><strong>Set the finished width</strong> you want to cut, then download the SVG (or a DXF for laser and CNC software).</li>
</ol>

<h2 id="what-traces-well">Which images trace well?</h2>
<p>Tracing draws new outlines around the shapes it sees, so the result depends on the picture:</p>
<ul>
<li><strong>Silhouettes, logos and clip art</strong> with solid shapes on a plain background trace very cleanly.</li>
<li><strong>Line drawings</strong> trace as thin filled shapes around each line. That suits cutting and engraving, not single-line pens.</li>
<li><strong>Photos</strong> come out blotchy, because soft shading has no hard edge to follow. For a photo, try the <a href="{{ route('tools.show', 'stencil-maker') }}">layered stencil maker</a>, which splits it into a few clean tones on purpose.</li>
<li><strong>Small or blurry JPGs</strong> leave rough edges. The tool enlarges small pictures before tracing to help, but a bigger, sharper original always gives a better result.</li>
</ul>

<h2 id="before-you-trace">Check for an SVG first</h2>
<p>Many design packs include an SVG next to the PNG preview. Tracing a preview gives you a rougher copy of a file you may already have, so look in the download first. Our <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a> and <a href="{{ route('categories.show', 't-shirt-designs') }}">T-shirt designs</a> list every format they include on each page.</p>

<h2 id="using-the-svg">Using the SVG</h2>
<p>The SVG uses filled shapes, with holes cut out properly, so letters like O and A keep their centers. Cricut Design Space uploads SVG files directly; in cutting software, check that the edition you use imports SVG, because some basic editions only take DXF. For laser and CNC work, the <a href="{{ route('tools.show', 'png-to-dxf') }}">PNG to DXF converter</a> uses the same tracer and saves a DXF sized in millimeters or inches.</p>
<p>Want to know more about tracing settings in desktop programs? Our guide <a href="{{ route('blog.show', 'png-to-dxf') }}">PNG to DXF: how to convert an image for laser and CNC</a> walks through Inkscape's Trace Bitmap and LightBurn's trace tool.</p>
@endif
