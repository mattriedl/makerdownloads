@if ($part === 'intro')
<p>Convert an SVG into a DXF for laser cutters, CNC routers, plasma tables and CAD programs. Unlike tracing a picture, this keeps the design's real shapes, so curves and corners stay exactly where the designer put them.</p>
@else
<h2 id="how-to-use">How to convert SVG to DXF</h2>
<ol>
<li><strong>Drop the SVG</strong> above. The tool reads its paths, basic shapes, groups and transforms.</li>
<li><strong>Check the size.</strong> The tool shows the size the file states and the size of the drawing itself. If the file doesn't say, it's read at 96 pixels per inch, the standard for SVG. To set an exact size, tick "Scale to a width of" and type the width you want.</li>
<li><strong>Choose units and layers.</strong> Pick millimeters or inches, and choose whether every outline goes on one layer or each stroke or fill color gets its own layer.</li>
<li><strong>Download the DXF.</strong> The preview shows the outlines exactly as they'll be saved.</li>
</ol>

<h2 id="what-changes">What happens to curves?</h2>
<p>SVG curves are saved as closely spaced straight segments that stay within 0.05 mm of the true curve, which is finer than a laser beam or router bit can show. Circles stay true circles when they aren't stretched. The drawing's lower-left corner is placed at 0,0, and the Y axis is flipped the way CAD programs expect, so the design isn't upside down.</p>

<h2 id="before-you-convert">Before you convert</h2>
<ul>
<li><strong>Turn text into paths.</strong> Text isn't shapes yet, so it's left out. In Inkscape, select the text and use Path &gt; Object to Path; in Illustrator, use Type &gt; Create Outlines.</li>
<li><strong>Embedded pictures are left out.</strong> They have no outlines to cut. Convert those with the <a href="{{ route('tools.show', 'png-to-dxf') }}">PNG to DXF converter</a>.</li>
<li><strong>Illustrator files can come out smaller.</strong> Some programs save SVG sizes at 72 pixels per inch instead of 96. If the size shown looks about three-quarters of what you expect, use "Scale to a width of" to set it.</li>
<li><strong>Open lines stay open.</strong> The tool tells you how many outlines aren't closed. Open lines are normal for score and engrave lines, but a part you cut out needs a closed outline.</li>
</ul>
<p>Our guide <a href="{{ route('blog.show', 'svg-to-dxf') }}">How to convert SVG to DXF (and DXF to SVG)</a> covers doing the same in Inkscape, including each export option. Looking for designs to cut? Browse our <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a> and <a href="{{ route('categories.show', 'cnc-models') }}">CNC models</a>.</p>
@endif
