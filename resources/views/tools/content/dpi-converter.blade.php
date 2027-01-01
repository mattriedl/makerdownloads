@if ($part === 'intro')
<p>Find out how big an image prints, change its DPI to 300 without touching a single pixel, or resize it to an exact print size for shirts, sublimation, stickers and wall art.</p>
@else
<h2 id="how-to-use">How to change the DPI of an image</h2>
<ol>
<li><strong>Drop a PNG or JPG</strong> above. You'll see its pixel size, the DPI saved in the file (if any) and how big it prints at 300 and 150 DPI.</li>
<li><strong>Choose what to do.</strong> "Change the DPI only" rewrites the DPI setting and keeps every pixel. "Resize to a print size" adds or removes pixels so the image fills the size you type at the DPI you choose.</li>
<li><strong>Download</strong> the new file. Its name ends with the DPI, so you can tell the copies apart.</li>
</ol>

<h2 id="what-dpi-means">What DPI actually changes</h2>
<p>A digital image is only pixels. DPI (dots per inch, also called PPI) is a number saved in the file that says how many of those pixels to print per inch. Changing it alone doesn't make the picture sharper or blurrier; it changes how big it prints:</p>
<div class="table-wrap"><table>
<thead><tr><th>Image width</th><th>At 300 DPI</th><th>At 150 DPI</th><th>At 72 DPI</th></tr></thead>
<tbody>
<tr><td>1,200 px</td><td>4 in</td><td>8 in</td><td>16.7 in</td></tr>
<tr><td>3,000 px</td><td>10 in</td><td>20 in</td><td>41.7 in</td></tr>
<tr><td>3,600 px</td><td>12 in</td><td>24 in</td><td>50 in</td></tr>
</tbody>
</table></div>
<p>So when a print shop asks for "300 DPI", it really wants enough pixels: the print width in inches times 300. A 12-inch-wide shirt print at 300 DPI needs 3,600 pixels across.</p>

<h2 id="set-or-resize">Change the DPI or resize?</h2>
<ul>
<li><strong>Change the DPI only</strong> when the image already has enough pixels but the file says 72 or 96 DPI, and a print service or design program reads that as too small or too low quality. For PNG and JPG, this edits only the file's header, so there's no quality loss at all.</li>
<li><strong>Resize</strong> when you need an exact size at a set DPI, such as a transfer that must be 11 by 11 inches at 300 DPI. Shrinking keeps the picture crisp. Enlarging adds pixels, but it can't add detail, so the tool warns you when you're enlarging. A vector version, turned into pixels with the <a href="{{ route('tools.show', 'svg-to-png') }}">SVG to PNG converter</a>, always prints sharper than an enlarged picture.</li>
</ul>
<p>Need a different format, like WEBP to PNG? Use the <a href="{{ route('tools.show', 'image-converter') }}">image converter</a>. For designs ready to print, see <a href="{{ route('blog.show', 'free-t-shirt-designs') }}">free T-shirt designs and how to print them</a>.</p>
@endif
