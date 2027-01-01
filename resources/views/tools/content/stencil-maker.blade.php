@if ($part === 'intro')
<p>Turn a photo into a multi-layer stencil. The tool splits the picture into a few tones, from light to dark, and makes a cut file for each one: spray-paint stencils held together with bridges, or solid layers to cut and stack for layered laser art.</p>
@else
<h2 id="how-to-use">How to make a layered stencil</h2>
<ol>
<li><strong>Drop a photo</strong> above. Pictures with clear light and shadow work best: faces lit from one side, pets, animals, cars and buildings.</li>
<li><strong>Choose stencils or stacked layers.</strong> Stencils are sheets with openings you spray or dab paint through. Stacked layers are solid pieces you cut from wood, card or acrylic and glue on top of each other.</li>
<li><strong>Pick the number of tones.</strong> Three (a base coat plus two stencils) is a good first project. Four or five show faces better, but every extra tone is one more sheet to cut and paint.</li>
<li><strong>Adjust detail and specks</strong> until the painted preview looks right. Lower detail gives bigger, simpler shapes that are easier to cut.</li>
<li><strong>Set the artwork width</strong> and download each layer as SVG or DXF for a cutting machine or laser, or as a PNG to print and cut by hand. "Download all layers" gets everything in one ZIP, with a note of the paint colors and order.</li>
</ol>

<h2 id="islands-and-bridges">Loose pieces and bridges</h2>
<p>In a stencil, any part of the sheet that's completely surrounded by an opening falls out when you cut it, like the middle of a letter O. Those loose parts are called islands. With bridges on, the tool connects each island to the rest of the sheet with a thin strip, taking the shortest route it finds, and opens up bits too small to hold a bridge. With bridges off, islands are outlined in red on the preview and counted under each layer, so you can fix them yourself.</p>
<p>Wider bridges make a sturdier stencil, and narrower ones are harder to see in the finished painting. Around 2 mm suits card and thin plastic at a typical size; go wider for big wall stencils. Stacked layers don't need bridges, because every piece is meant to be separate.</p>

<h2 id="painting">Painting and stacking order</h2>
<ul>
<li><strong>Stencils:</strong> paint the base coat color over the whole area first. Then spray through stencil 1, the lightest, and work toward the darkest. Each stencil opens everything at its tone and darker, so later coats land on top of earlier ones.</li>
<li><strong>Stacked layers:</strong> cut the base as a full rectangle in the lightest color, then glue layer 1 on top, then layer 2 and so on, with the darkest piece on top.</li>
<li><strong>Lining up:</strong> with "Sheet border and registration holes" on, every layer has the same outer border and four small holes in the corners. Tape the sheets through those holes, or use pins or dowels for stacked wood.</li>
</ul>
<p>The colors shown are the average color of each tone in your photo. Use them as a guide, or paint in any colors you like: light to dark order is what matters.</p>
<p>Want ready-made designs instead? Browse our <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a>, including layered designs, or read <a href="{{ route('blog.show', 'free-laser-cut-files') }}">where to find free laser cut files and how to use them</a>.</p>
@endif
