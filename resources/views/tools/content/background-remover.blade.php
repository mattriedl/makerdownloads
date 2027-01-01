@if ($part === 'intro')
<p>Remove a white or solid-color background from a logo, clip art or design, and save it as a transparent PNG for shirts, stickers, sublimation and cut files. It's made for plain backgrounds, not busy photos.</p>
@else
<h2 id="how-to-use">How to remove a background</h2>
<ol>
<li><strong>Drop your image</strong> above. The tool picks the background color from the edges of the picture.</li>
<li><strong>Check the result</strong> on the checkerboard, which shows transparent areas. If it picked the wrong color, click the background in the picture.</li>
<li><strong>Adjust the tolerance.</strong> Raise it to clear shades close to the background, such as a faint shadow or JPG noise. Lower it if parts of the design start to vanish.</li>
<li><strong>Download the PNG.</strong> PNG keeps transparency, and the original DPI is kept.</li>
</ol>

<h2 id="edges-or-everywhere">Edges or everywhere?</h2>
<ul>
<li><strong>Background touching the edges</strong> clears only the background connected to the border. White inside the design, like eyes or letters, stays. This is the right choice most of the time.</li>
<li><strong>That color everywhere</strong> also clears enclosed areas, such as the inside of an O. Use it when those should be see-through too.</li>
</ul>

<h2 id="limits">What it can and can't do</h2>
<p>This tool compares colors, so it's quick and exact on flat backgrounds. It can't pick a person or product out of a real-world photo, where the background has many colors. For a design you'll cut rather than print, the <a href="{{ route('tools.show', 'png-to-svg') }}">PNG to SVG converter</a> traces the shapes and drops the background for you.</p>
<p>Next steps: preview the result on a shirt with the <a href="{{ route('tools.show', 't-shirt-mockup') }}">T-shirt mockup generator</a>, or read about <a href="{{ route('blog.show', 'free-t-shirt-designs') }}">free T-shirt designs and how to print them</a>.</p>
@endif
