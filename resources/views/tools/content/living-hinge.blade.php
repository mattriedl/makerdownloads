@if ($part === 'intro')
<p>Make a living hinge pattern: rows of short, staggered cuts that let plywood, MDF or acrylic bend around a curve. Set the size and spacing, preview it, and download it as SVG or DXF.</p>
@else
<h2 id="how-to-use">How to make a living hinge</h2>
<ol>
<li><strong>Set the hinge width and length.</strong> Width runs along the cuts; length is the part of the sheet that bends.</li>
<li><strong>Choose the cut length, bridge and row spacing.</strong> The bridge is the uncut gap between two cuts on the same row. Neighbouring rows are shifted by half a step so the bridges alternate.</li>
<li><strong>Keep or remove the outline.</strong> The outline gives the hinge a frame of solid material around it; set its margin or untick it to place the pattern inside your own design.</li>
<li><strong>Download</strong> the SVG or DXF. Hinge cuts and the outline use different colors (and layers in the DXF), so you can give them different settings.</li>
</ol>

<h2 id="flexibility">Making it bend more or less</h2>
<div class="table-wrap"><table>
<thead><tr><th>Change</th><th>Effect</th></tr></thead>
<tbody>
<tr><td>Rows closer together</td><td>More flexible, more fragile, and more heat in the material</td></tr>
<tr><td>Longer cuts</td><td>More flexible</td></tr>
<tr><td>Shorter bridges</td><td>More flexible but weaker</td></tr>
<tr><td>Longer hinge length</td><td>Bends in a wider, gentler curve</td></tr>
</tbody>
</table></div>
<p>The starting values here are only a first guess. Every sheet behaves differently, so cut a small test piece with your material and settings before the real project. Rows placed closer than your laser's kerf will burn together.</p>
<p>Pair the hinge with the <a href="{{ route('tools.show', 'box-maker') }}">box maker</a> for boxes with curved corners, and find designs to cut in our <a href="{{ route('categories.show', 'laser-cut-files') }}">free laser cut files</a>.</p>
@endif
