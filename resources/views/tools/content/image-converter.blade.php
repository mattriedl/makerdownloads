@if ($part === 'intro')
<p>Convert images between PNG, JPG and WEBP: WEBP to PNG, PNG to JPG, JPG to PNG and the rest. Drop in one file or a whole batch, then download each one or all of them as a ZIP.</p>
@else
<h2 id="how-to-use">How to convert an image</h2>
<ol>
<li><strong>Choose the format</strong> you need in "Convert to".</li>
<li><strong>Drop your images</strong> in the box. You can add up to 50 at once, in any mix of formats.</li>
<li><strong>Download</strong> each file, or all of them as one ZIP.</li>
</ol>
<p>Changing the format or quality converts the same files again, so you can compare sizes before you download.</p>

<h2 id="which-format">PNG, JPG or WEBP: which should you use?</h2>
<div class="table-wrap"><table>
<thead><tr><th>Format</th><th>Transparency</th><th>Best for</th></tr></thead>
<tbody>
<tr><td>PNG</td><td>Yes</td><td>Designs with clear backgrounds, logos, print-on-demand uploads and anything you'll trace or cut. It doesn't lose quality when saved.</td></tr>
<tr><td>JPG</td><td>No</td><td>Photos where a small file matters more than perfect edges. Each save loses a little quality.</td></tr>
<tr><td>WEBP</td><td>Yes</td><td>Websites and online shops: usually smaller than PNG or JPG at similar quality. Some older programs can't open it.</td></tr>
</tbody>
</table></div>
<p>For shirts, sublimation and cut files, PNG is usually the safest choice because it keeps the transparent background around the design. When you convert a PNG with transparency to JPG, the clear areas are filled with the color you pick, white by default.</p>

<h2 id="good-to-know">Good to know</h2>
<ul>
<li><strong>Converting doesn't add detail.</strong> A blurry JPG saved as PNG is still blurry, just in a bigger file.</li>
<li><strong>Print DPI is kept</strong> when the new file is PNG or JPG. To change it, use the <a href="{{ route('tools.show', 'dpi-converter') }}">DPI converter</a>.</li>
<li><strong>Camera details are removed.</strong> The new file doesn't carry the original's EXIF data, such as camera model or location.</li>
<li><strong>Need a vector file?</strong> Changing PNG to SVG takes tracing, not conversion. Use the <a href="{{ route('tools.show', 'png-to-svg') }}">PNG to SVG converter</a>.</li>
</ul>
<p>Looking for designs to print? See our guide to <a href="{{ route('blog.show', 'free-t-shirt-designs') }}">free T-shirt designs and how to print them</a>.</p>
@endif
