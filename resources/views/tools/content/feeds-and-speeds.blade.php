@if ($part === 'intro')
<p>Work out the feed rate for your CNC router from spindle speed, number of flutes and chip load, or find the chip load you're actually cutting at from a feed rate you already use. Metric or imperial.</p>
@else
<h2 id="how-to-use">How to use the calculator</h2>
<ol>
<li><strong>Pick metric or imperial</strong>, and whether you want the feed rate or the chip load.</li>
<li><strong>Enter the bit diameter, flutes and spindle speed.</strong> Your spindle or router dial gives the RPM.</li>
<li><strong>Enter the chip load from your bit maker's chart</strong> for your material, or the feed rate you're using now.</li>
</ol>

<h2 id="formulas">The formulas</h2>
<ul>
<li><strong>Feed rate</strong> = RPM × flutes × chip load. At 18,000 RPM, 2 flutes and 0.05 mm per tooth, that's 1,800 mm per minute.</li>
<li><strong>Chip load</strong> = feed rate ÷ (RPM × flutes).</li>
<li><strong>Surface speed</strong> = RPM × π × diameter, shown in meters per minute, or in surface feet per minute (SFM) for inches.</li>
</ul>
<p>Chip load is the thickness of the chip each cutting edge takes. Too small, and the bit rubs and heats up instead of cutting; too big, and it can chatter or break. That's why the right value depends on the bit and the material, and why this calculator asks for it rather than guessing.</p>

<h2 id="tips">Tips</h2>
<ul>
<li><strong>Start from the bit maker's numbers</strong> and adjust by the sound and the chips: clean chips rather than dust usually means you're in the right range.</li>
<li><strong>If the feed rate is too fast for your machine,</strong> lower the RPM and keep the chip load, rather than slowing the feed alone.</li>
<li><strong>Depth of cut and stepover</strong> matter too; keep them within what your bit maker and machine recommend.</li>
</ul>
<p>Looking for projects to carve? See our <a href="{{ route('categories.show', 'cnc-models') }}">free CNC models</a> and the guide to <a href="{{ route('blog.show', 'free-cnc-files') }}">free CNC files for router projects</a>.</p>
@endif
