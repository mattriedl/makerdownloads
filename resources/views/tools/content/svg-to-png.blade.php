@if ($part === 'intro')
<p>Convert an SVG into a PNG, JPG or WEBP at exactly the size you need. Because an SVG is drawn from shapes, it comes out sharp at any size, with a transparent or colored background and the print DPI saved in the file.</p>
@else
<h2 id="how-to-use">How to convert SVG to PNG</h2>
<ol>
<li><strong>Drop the SVG</strong> above. It starts at 2,000 pixels wide, or the file's own size if that's bigger.</li>
<li><strong>Set the size.</strong> Type a width or height (the other follows so nothing stretches), or use 1×, 2× or 4× the file's own size.</li>
<li><strong>Pick a background and DPI.</strong> Keep it transparent for shirts and stickers, or choose white or another color. The DPI doesn't change the pixels; it tells printers and design programs how big to print it.</li>
<li><strong>Download</strong> the PNG, JPG or WEBP.</li>
</ol>

<h2 id="what-size">What size should you pick?</h2>
<p>For printing, multiply the print size by the DPI. A design printed 10 inches wide at 300 DPI needs 3,000 pixels across; at 150 DPI it needs 1,500. The line under the DPI box shows how big your chosen size prints. For mockups and online listings, 2,000 pixels on the long side is plenty for most shops.</p>
<p>Print shops and transfer services often ask for 300 DPI at the final print size. Check their guidelines if you're not sure, then size the file with this tool or the <a href="{{ route('tools.show', 'dpi-converter') }}">DPI converter</a>.</p>

<h2 id="good-to-know">Good to know</h2>
<ul>
<li><strong>Fonts:</strong> text in an SVG uses fonts installed on your computer. If the design relies on a font you don't have, a different one shows up. Converting text to paths in your design program first avoids this.</li>
<li><strong>Linked pictures:</strong> browsers don't load pictures that an SVG links to from another file or website, for security. Images embedded inside the SVG work.</li>
<li><strong>JPG has no transparency,</strong> so a transparent background becomes white unless you pick another color.</li>
</ul>
<p>Going the other way? The <a href="{{ route('tools.show', 'png-to-svg') }}">PNG to SVG converter</a> traces a picture into a vector file, and <a href="{{ route('tools.show', 'svg-to-dxf') }}">SVG to DXF</a> makes a cut file for laser and CNC.</p>
@endif
