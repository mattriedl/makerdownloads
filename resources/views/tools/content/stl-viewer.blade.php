@if ($part === 'intro')
<p>Open an STL file right in your browser to check a 3D model before you print it. Spin and zoom the model, and see its size, triangle count, volume and an estimated weight in PLA.</p>
@else
<h2 id="how-to-use">How to view an STL file</h2>
<ol>
<li><strong>Drop the STL</strong> above. Binary and text (ASCII) STL files both work.</li>
<li><strong>Drag to turn the model</strong>, and scroll or use the zoom buttons to look closer. "Reset view" brings it back.</li>
<li><strong>Read the details</strong> under the view: size, triangles, surface area, volume and solid PLA weight.</li>
</ol>

<h2 id="reading-the-numbers">Reading the numbers</h2>
<ul>
<li><strong>Size:</strong> STL files have no units. Almost all 3D printing models use millimeters, so a size of 28 usually means 28 mm. If a model looks tiny in your slicer, it may have been made in inches or meters.</li>
<li><strong>Volume and weight:</strong> worked out from the triangles, which is exact for a closed model. A real print with walls and infill weighs less, so use your slicer's figure for cost, or the <a href="{{ route('tools.show', 'print-cost-calculator') }}">3D print cost calculator</a>.</li>
<li><strong>Triangles:</strong> more triangles means smoother curves and a bigger file. Very high counts can slow some slicers down.</li>
</ul>
<p>New to the format? Read <a href="{{ route('blog.show', 'what-is-an-stl-file') }}">what an STL file is and how to print one</a> and <a href="{{ route('blog.show', '3mf-vs-stl') }}">3MF vs STL</a>. Looking for something to print? Browse <a href="{{ route('categories.show', 'tabletop-miniatures') }}">free 3D printable miniatures</a>.</p>
@endif
