@if ($part === 'intro')
<p>Mirror a design for iron-on vinyl, sublimation, transfer paper or glass etching. Drop in an image or SVG, flip it left to right (or upside down), and download the mirrored copy.</p>
@else
<h2 id="how-to-use">How to mirror an image</h2>
<ol>
<li><strong>Drop your design</strong> above. PNG, JPG, WEBP and SVG all work.</li>
<li><strong>Keep "Mirror left to right" ticked</strong> for iron-on and sublimation. Flip upside down or rotate only if your layout needs it.</li>
<li><strong>Download.</strong> Pictures come back as PNG with the original DPI, so they print at the same size; SVG files stay SVG.</li>
</ol>

<h2 id="when-to-mirror">When do you need to mirror?</h2>
<ul>
<li><strong>Heat transfer vinyl (iron-on):</strong> it's cut from the back with the shiny carrier side down, so the design is cut mirrored.</li>
<li><strong>Sublimation and transfer paper:</strong> the print faces the shirt or mug when pressed, so it's usually printed mirrored. Check your paper's instructions, because some are made to print without mirroring.</li>
<li><strong>Adhesive vinyl and printed stickers:</strong> don't mirror; they're applied face up.</li>
<li><strong>Glass and window designs</strong> seen from the other side need mirroring too.</li>
</ul>
<p>Most cutting software, including Cricut Design Space, also has a mirror switch at cut time. This tool is for when you need the mirrored file itself, to print, share or open in another program.</p>
<p>Getting a design ready to print? Set its print size with the <a href="{{ route('tools.show', 'dpi-converter') }}">DPI converter</a>, clear a white background with the <a href="{{ route('tools.show', 'background-remover') }}">background remover</a>, and browse <a href="{{ route('categories.show', 't-shirt-designs') }}">free T-shirt designs</a>.</p>
@endif
