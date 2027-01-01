@if ($part === 'intro')
<p>See how a design looks on a T-shirt before you print it. Pick any shirt color, drag and resize your design inside the print area, and save a mockup picture for your shop listing or to show a customer.</p>
@else
<h2 id="how-to-use">How to make a T-shirt mockup</h2>
<ol>
<li><strong>Drop your design</strong> above. A PNG or SVG with a transparent background looks most natural.</li>
<li><strong>Choose the shirt color.</strong> Try light and dark shirts: designs with thin dark lines can disappear on black.</li>
<li><strong>Drag the design into place</strong> and use the size slider. The dashed box shows a typical chest print area; "Center left to right" lines it up.</li>
<li><strong>Download the mockup</strong> as a PNG, on white or with a transparent background.</li>
</ol>

<h2 id="tips">Tips for better mockups</h2>
<ul>
<li><strong>Remove backgrounds first.</strong> A white box around the design shows on colored shirts. The <a href="{{ route('tools.show', 'background-remover') }}">background remover</a> clears it.</li>
<li><strong>Check contrast.</strong> If a design needs a white underbase or a second color on dark shirts, the mockup makes it obvious before you press anything.</li>
<li><strong>Size for real.</strong> Placement on the mockup is a guide. When you print, set the real size with the <a href="{{ route('tools.show', 'dpi-converter') }}">DPI converter</a>.</li>
</ul>
<p>Need a design? Browse <a href="{{ route('categories.show', 't-shirt-designs') }}">free T-shirt designs</a> and <a href="{{ route('categories.show', 'graphics-icons') }}">graphics and icons</a>.</p>
@endif
