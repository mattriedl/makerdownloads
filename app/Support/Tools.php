<?php

namespace App\Support;

/**
 * The free browser-based maker tools at /tools. Every conversion runs in the visitor's browser
 * (resources/js/tools), so no file is uploaded or stored. Page text lives in
 * resources/views/tools/content/{slug}.blade.php; the widget markup in tools/widgets/{widget}.blade.php.
 */
class Tools
{
    /** @return array<string, array<string, mixed>> keyed by slug, in the order the hub lists them */
    public static function all(): array
    {
        return [
            'stencil-maker' => [
                'name' => 'Layered Stencil Maker',
                'title' => 'Layered Stencil Maker',
                'seo_title' => 'Layered Stencil Maker – Photo to Multi-Layer Stencil SVG & DXF',
                'seo_description' => 'Turn a photo into a multi-layer stencil for spray paint or stacked laser-cut layers. Bridges hold loose pieces. Download SVG, DXF and PNG free, with no upload.',
                'summary' => 'Split a photo into tone layers for spray-paint stencils or stacked laser-cut art, with bridges for loose pieces.',
                'widget' => 'stencil',
                'icon' => 'layout',
                'group' => 'Laser and cutting',
                'access' => 'account', // guests can try it; downloading needs a free account
                'faq' => [
                    ['Is the stencil maker free?', 'Yes. It runs in your browser, so the photo is never uploaded, and you can download SVG, DXF and PNG files for every layer.'],
                    ['How many layers should a stencil have?', 'Three tones (a base coat plus two stencils) is a good start. Portraits usually look better with four or five, but each extra tone is another sheet to cut, paint and line up.'],
                    ['What are bridges in a stencil?', 'Bridges are thin strips of stencil sheet that hold loose parts, such as the middle of a letter O, so they don\'t fall out when cut. The tool adds them automatically when bridges are turned on.'],
                    ['Can I use it for layered laser-cut wood art?', 'Yes. Choose Stacked layers to get solid pieces for each tone, download the DXF or SVG files, cut each layer and glue them in order from light to dark.'],
                ],
            ],
            'png-to-svg' => [
                'name' => 'PNG to SVG',
                'title' => 'PNG to SVG Converter',
                'seo_title' => 'PNG to SVG Converter – Free Image Tracing for Cricut and Laser',
                'seo_description' => 'Convert PNG or JPG to SVG by tracing it into clean vector shapes for Cricut, vinyl and laser cutting. Black and white or color layers. Free, no upload needed.',
                'summary' => 'Trace a PNG or JPG into an SVG cut file, in black and white or color layers.',
                'widget' => 'trace',
                'output' => 'svg',
                'icon' => 'scissors',
                'group' => 'Laser and cutting',
                'access' => 'account', // guests can try it; downloading needs a free account
                'faq' => [
                    ['Is this PNG to SVG converter free?', 'Yes. It\'s free, and it runs in your browser, so your image is never uploaded to a server.'],
                    ['Will the SVG look exactly like my PNG?', 'Not exactly. Tracing draws new outlines around the shapes in the picture, so clean logos and silhouettes come out very close, while photos and soft shading get simplified into flat shapes.'],
                    ['Can I use the SVG in Cricut Design Space?', 'Yes. Cricut Design Space uploads SVG files. Use black and white mode for a single cut layer, or color mode for one layer per color.'],
                    ['Can I convert JPG to SVG too?', 'Yes. JPG, WEBP, GIF and BMP work the same way. JPGs can have rough edges from compression, so raise Ignore specks or Soften rough edges if the trace looks noisy.'],
                ],
            ],
            'png-to-dxf' => [
                'name' => 'PNG to DXF',
                'title' => 'PNG to DXF Converter',
                'seo_title' => 'PNG to DXF Converter – Trace Images for Laser, CNC and Plasma',
                'seo_description' => 'Convert a PNG or JPG to a DXF cut file: trace the image, set the finished width in mm or inches, and download. Free, runs in your browser, nothing is uploaded.',
                'summary' => 'Trace a picture into a DXF sized in mm or inches for laser, CNC router or plasma.',
                'widget' => 'trace',
                'output' => 'dxf',
                'icon' => 'cube',
                'group' => 'Laser and cutting',
                'access' => 'account', // guests can try it; downloading needs a free account
                'faq' => [
                    ['Is the PNG to DXF converter free?', 'Yes. It\'s free and runs in your browser, so the image never leaves your device.'],
                    ['What size will the DXF be?', 'The size you enter as the finished width, in millimeters or inches. The height follows the picture\'s proportions, and the DXF records its unit.'],
                    ['Which DXF version does it save?', 'AutoCAD R12 ASCII DXF with closed polylines, the simpler version that laser, CNC, plasma and CAD programs import most reliably.'],
                    ['Does it work with JPG files?', 'Yes. JPG, WEBP, GIF and BMP work too. Clean, high-contrast art gives the best outlines.'],
                ],
            ],
            'svg-to-dxf' => [
                'name' => 'SVG to DXF',
                'title' => 'SVG to DXF Converter',
                'seo_title' => 'SVG to DXF Converter – Free, Keeps Curves, Sized in mm or Inches',
                'seo_description' => 'Convert SVG to DXF for laser, CNC and CAD. Keeps the real shapes, sizes them in mm or inches, and layers by color. Free, in your browser, with no upload needed.',
                'summary' => "Turn an SVG into an R12 DXF without tracing, so the designer's curves stay exact.",
                'widget' => 'svg-dxf',
                'icon' => 'code',
                'group' => 'Laser and cutting',
                'faq' => [
                    ['Is the SVG to DXF converter free?', 'Yes. It\'s free, and the conversion runs in your browser, so your file is never uploaded.'],
                    ['Does it keep curves?', 'Curves are saved as short straight segments that stay within 0.05 mm of the original curve, and unstretched circles stay true circles. That\'s finer than a laser or router can cut.'],
                    ['Why is my text missing from the DXF?', 'Text in an SVG isn\'t shapes yet. Convert it to paths in your design program first, such as Path > Object to Path in Inkscape, then convert again.'],
                    ['Why is the DXF the wrong size?', 'Some programs save SVG sizes at 72 pixels per inch instead of the standard 96, which makes the drawing come out about three-quarters size. Tick Scale to a width of and type the size you want.'],
                ],
            ],
            'image-converter' => [
                'name' => 'Image Converter',
                'title' => 'Image Converter: PNG, JPG and WEBP',
                'seo_title' => 'Image Converter – WEBP to PNG, PNG to JPG and JPG to PNG Free',
                'seo_description' => 'Convert images between PNG, JPG and WEBP in your browser: WEBP to PNG, PNG to JPG, JPG to PNG and more. Batch convert and download as a ZIP. Free, no upload.',
                'summary' => 'Convert PNG, JPG and WEBP in any direction, one file or a whole batch.',
                'widget' => 'convert',
                'icon' => 'photo',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['Is this image converter free?', 'Yes. It\'s free, there\'s no sign-up, and your images are converted in your browser without being uploaded.'],
                    ['How do I convert WEBP to PNG?', 'Choose PNG in Convert to, drop your WEBP files in the box, then download each one or all of them as a ZIP.'],
                    ['Will converting to PNG improve quality?', 'No. PNG doesn\'t lose quality when saved, but it can\'t restore detail a JPG or WEBP already lost.'],
                    ['Why did my transparent background turn white?', 'JPG doesn\'t support transparency, so clear areas are filled with the color you pick. Choose PNG or WEBP to keep transparency.'],
                ],
            ],
            'svg-to-png' => [
                'name' => 'SVG to PNG',
                'title' => 'SVG to PNG Converter',
                'seo_title' => 'SVG to PNG Converter – Any Size, Transparent, with Print DPI',
                'seo_description' => 'Convert SVG to PNG, JPG or WEBP at any pixel size, with a transparent or colored background and the print DPI saved in the file. Free and private, no upload.',
                'summary' => 'Render an SVG as a sharp PNG, JPG or WEBP at the size you need for print or mockups.',
                'widget' => 'svg-raster',
                'icon' => 'monitor',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['Is this SVG to PNG converter free?', 'Yes. It\'s free and runs in your browser, so the SVG is never uploaded.'],
                    ['Can I keep a transparent background?', 'Yes. Leave Background set to Transparent and save as PNG or WEBP. JPG can\'t store transparency.'],
                    ['What size should I export for printing?', 'Multiply the print size in inches by the DPI. A 10-inch print at 300 DPI needs 3,000 pixels across.'],
                    ['Why does the text look different?', 'Text uses fonts installed on your computer. If the design uses a font you don\'t have, convert the text to paths in your design program first.'],
                ],
            ],
            'dpi-converter' => [
                'name' => 'DPI Converter',
                'title' => 'DPI Converter and Print Size Calculator',
                'seo_title' => 'DPI Converter – Change Image DPI to 300 and Check Print Size',
                'seo_description' => 'Change the DPI of a PNG or JPG to 300 without losing quality, see how big it prints, or resize it to an exact print size for shirts and sublimation. Free.',
                'summary' => 'See how big an image prints, set it to 300 DPI, or resize it to an exact print size.',
                'widget' => 'dpi',
                'icon' => 'book',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['Does changing the DPI reduce quality?', 'No. Changing only the DPI of a PNG or JPG rewrites a setting in the file and keeps every pixel. Only resizing adds or removes pixels.'],
                    ['How do I make an image 300 DPI?', 'Drop it in, set DPI to 300 and download. If it then prints too small, it doesn\'t have enough pixels for that size at 300 DPI, and enlarging won\'t add real detail.'],
                    ['How many pixels do I need for a 12-inch print?', 'At 300 DPI, 12 inches times 300 is 3,600 pixels. At 150 DPI, it\'s 1,800 pixels.'],
                    ['Is DPI the same as PPI?', 'For digital images, people use both to mean pixels per inch. Strictly, DPI describes printer dots and PPI describes image pixels, but image files store a single number either way.'],
                ],
            ],
            'box-maker' => [
                'name' => 'Box Maker',
                'title' => 'Laser Cut Box Generator',
                'seo_title' => 'Laser Cut Box Generator – Free Finger Joint Box Maker, SVG and DXF',
                'seo_description' => 'Make a finger joint box for laser cutting or CNC: enter the size and material thickness, set the kerf, and download every panel as SVG or DXF. Free, no sign-up.',
                'summary' => 'Enter a size and thickness to get a finger-joint box, every panel ready to cut.',
                'widget' => 'box',
                'icon' => 'cube',
                'group' => 'Laser and cutting',
                'faq' => [
                    ['Are the sizes inside or outside?', 'Either. Choose Outside to set the box\'s overall size, or Inside to set the space inside it; the tool adds the material thickness for you.'],
                    ['What is kerf and why does it matter?', 'Kerf is the width of material the laser or bit removes. It makes fingers slightly smaller and slots slightly bigger, so joints come out loose. Entering your kerf makes every finger that much wider to make up for it.'],
                    ['How wide should the fingers be?', 'Fingers about three times the material thickness are a common starting point. Much narrower fingers can snap, especially in plywood.'],
                    ['Which file should I download?', 'SVG works in most laser software, such as LightBurn, xTool Studio and Glowforge. DXF suits CNC and CAD programs. Both hold the same panels at real size.'],
                ],
            ],
            'living-hinge' => [
                'name' => 'Living Hinge',
                'title' => 'Living Hinge Generator',
                'seo_title' => 'Living Hinge Generator – Free Laser Cut Flex Pattern, SVG and DXF',
                'seo_description' => 'Make a living hinge pattern for laser cut wood or acrylic: set the hinge size, cut length, bridge and row spacing, then download it as SVG or DXF. Free to use.',
                'summary' => 'Staggered cut patterns that let plywood, MDF or acrylic bend, as SVG or DXF.',
                'widget' => 'hinge',
                'icon' => 'layout',
                'group' => 'Laser and cutting',
                'faq' => [
                    ['What is a living hinge?', 'A living hinge is a pattern of rows of short, staggered cuts that lets a rigid sheet, such as plywood, bend without breaking.'],
                    ['How do I make the hinge bend more?', 'Move the rows closer together, make the cuts longer or make the bridges shorter. Each change makes the hinge more flexible but weaker, so cut a test piece first.'],
                    ['Which materials work?', 'Thin plywood and MDF are the most common. Acrylic can work with gentle bends but cracks more easily. Test with the exact sheet you plan to use.'],
                    ['Why are the hinge lines red?', 'The cut lines are red and the outline is black so you can give them different settings in your laser software, or delete the outline if you don\'t need it.'],
                ],
            ],
            'kerf-test' => [
                'name' => 'Kerf Test',
                'title' => 'Laser Kerf Test and Calculator',
                'seo_title' => 'Laser Kerf Test and Calculator – Measure Your Kerf in mm',
                'seo_description' => 'Find your laser or CNC kerf: cut the free test square and slot comb, measure the square, and the calculator gives your kerf. Download the test as SVG or DXF.',
                'summary' => 'Cut a test square, measure it, and get your exact kerf for tight-fitting joints.',
                'widget' => 'kerf',
                'icon' => 'scissors',
                'group' => 'Laser and cutting',
                'faq' => [
                    ['What is kerf?', 'Kerf is the width of material a laser beam or router bit removes as it cuts. Each cut edge moves half the kerf into the material.'],
                    ['How is kerf calculated here?', 'The square is drawn at the size you set. A cut part loses half the kerf on each side, so the kerf is the drawn size minus the size you measure.'],
                    ['What are the slots for?', 'The comb has seven slots from 0.3 mm under to 0.3 mm over your material thickness. The slot your sheet slides into snugly shows which slot width gives a press fit.'],
                    ['Does kerf change?', 'Yes. It depends on the material, thickness, power, speed and focus, so test again when any of those change.'],
                ],
            ],
            'feeds-and-speeds' => [
                'name' => 'Feeds and Speeds',
                'title' => 'CNC Feeds and Speeds Calculator',
                'seo_title' => 'Feeds and Speeds Calculator – CNC Feed Rate and Chip Load',
                'seo_description' => 'Work out CNC router feed rate from spindle RPM, flutes and chip load, or find the chip load from a feed rate. Metric or imperial, with surface speed. Free.',
                'summary' => 'Feed rate from RPM, flutes and chip load, or chip load from your feed rate.',
                'widget' => 'feeds',
                'downloads' => false,
                'icon' => 'bolt',
                'group' => 'CNC and 3D printing',
                'faq' => [
                    ['How is feed rate calculated?', 'Feed rate equals spindle speed (RPM) times the number of flutes times the chip load per tooth. For example, 18,000 RPM × 2 flutes × 0.05 mm is 1,800 mm per minute.'],
                    ['Where do I find the chip load?', 'From the bit maker\'s chart for your material and bit diameter. Chip loads vary a lot between materials and bits, so this calculator doesn\'t guess one.'],
                    ['What is surface speed?', 'Surface speed is how fast the cutting edge moves through the material, in meters per minute or surface feet per minute (SFM). It equals RPM times pi times the bit diameter.'],
                    ['What if the feed rate is faster than my machine allows?', 'Lower the spindle speed and keep the same chip load, so the feed rate drops with it. Running the spindle fast with a slow feed rubs instead of cutting and can overheat the bit.'],
                ],
            ],
            'print-cost-calculator' => [
                'name' => '3D Print Cost',
                'title' => '3D Print Cost Calculator',
                'seo_title' => '3D Print Cost Calculator – Filament Weight, Length and Cost',
                'seo_description' => 'Work out a 3D print\'s cost: filament grams or meters from your slicer, spool price and electricity. Converts filament length to weight for PLA, PETG and ABS.',
                'summary' => 'Filament weight, length and cost plus electricity for any print.',
                'widget' => 'filament',
                'downloads' => false,
                'icon' => 'cube',
                'group' => 'CNC and 3D printing',
                'faq' => [
                    ['How do I convert filament length to weight?', 'Weight equals the filament\'s cross-section area times its length times the material\'s density. One meter of 1.75 mm PLA at 1.24 g/cm³ weighs about 3 grams.'],
                    ['How many meters are on a 1 kg spool?', 'About 335 meters for 1.75 mm PLA at 1.24 g/cm³. Denser or thicker filament gives fewer meters per kilogram.'],
                    ['Where do I find the filament used?', 'Your slicer shows it after slicing, usually as grams, meters or both, along with the estimated print time.'],
                    ['Are the densities exact?', 'They\'re typical values. Brands and blends differ, so use the density on your spool\'s data sheet for the most accurate answer.'],
                ],
            ],
            'inch-mm-converter' => [
                'name' => 'Inches and mm',
                'title' => 'Inches to mm Converter with Fractions',
                'seo_title' => 'Inches to mm Converter – Fractions to mm and mm to Inches',
                'seo_description' => 'Convert inches to mm and mm to inches, including fractions like 1 3/8. Rounds to the nearest 1/16, 1/32 or 1/64 inch, with a fraction to mm chart for makers.',
                'summary' => 'Inches to mm and back, with fractions and a 1/64 inch chart.',
                'widget' => 'units',
                'downloads' => false,
                'icon' => 'book',
                'group' => 'CNC and 3D printing',
                'faq' => [
                    ['How many mm are in an inch?', 'Exactly 25.4 mm. The inch has been defined that way since 1959.'],
                    ['How do I type a fraction?', 'Type it the way you\'d say it, such as 1 3/8, 1-3/8 or 3/4. Decimals like 1.375 work too.'],
                    ['Why does the fraction show a small difference?', 'A millimeter value rarely lands exactly on a fraction. The tool shows the nearest 1/16, 1/32 or 1/64 inch and how far off that fraction is in millimeters.'],
                    ['What is 1/8 inch in mm?', '1/8 inch is exactly 3.175 mm. The chart below the converter lists every 1/64 inch.'],
                ],
            ],
            'mirror-image' => [
                'name' => 'Mirror Image',
                'title' => 'Mirror Image Tool',
                'seo_title' => 'Mirror Image Tool – Flip Images for Iron-On and Sublimation',
                'seo_description' => 'Mirror an image or SVG in one click for iron-on vinyl, sublimation and glass etching. Flip it left to right or upside down, or rotate it. Free, no upload.',
                'summary' => 'Flip a design left to right for iron-on vinyl, sublimation and transfers.',
                'widget' => 'mirror',
                'icon' => 'photo',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['Why do I need to mirror a design?', 'Iron-on vinyl is cut from the back, and sublimation and many transfers are printed face down, so the design has to be reversed to read the right way once it\'s pressed.'],
                    ['Does mirroring an SVG keep it as a vector?', 'Yes. An SVG is mirrored by wrapping the artwork in a transform, so it stays a sharp, scalable vector file.'],
                    ['Will the print size change?', 'No. The pixels are only rearranged, and the DPI saved in the original file is kept, so it prints at the same size.'],
                    ['Can I mirror in Cricut Design Space instead?', 'Yes, Design Space has a Mirror switch for each mat before cutting. This tool helps when you need a mirrored file for printing, pressing or another program.'],
                ],
            ],
            'background-remover' => [
                'name' => 'Background Remover',
                'title' => 'Background Remover for Designs',
                'seo_title' => 'Background Remover – Remove White or Solid Backgrounds Free',
                'seo_description' => 'Remove a white or solid-color background from a logo, clip art or design and save a transparent PNG for shirts, stickers and sublimation. Free and private.',
                'summary' => 'Make a white or solid-color background transparent for shirts, stickers and cut files.',
                'widget' => 'bgremove',
                'icon' => 'photo',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['What kinds of images does it work on?', 'Designs on a plain, solid background, such as logos, clip art, text and drawings on white. It doesn\'t cut people or objects out of busy photo backgrounds.'],
                    ['Why are some parts of my design disappearing?', 'When the design contains the same color as the background, those parts get removed too. Choose "Background touching the edges" so only the connected background is cleared, or lower the tolerance.'],
                    ['How do I get rid of a white halo around the design?', 'Raise the tolerance a little and keep Soften edges on. JPGs often have a faint halo from compression, so a PNG original gives cleaner edges.'],
                    ['Is my image uploaded?', 'No. Everything happens in your browser, and the transparent PNG is saved straight to your device.'],
                ],
            ],
            't-shirt-mockup' => [
                'name' => 'T-Shirt Mockup',
                'title' => 'T-Shirt Mockup Generator',
                'seo_title' => 'T-Shirt Mockup Generator – Free Shirt Mockup in Any Color',
                'seo_description' => 'Preview your design on a T-shirt in any color: drag it into place, resize it within the print area and save a PNG mockup for your listings. Free, no upload.',
                'summary' => 'See a design on a shirt in any color and save a mockup picture.',
                'widget' => 'mockup',
                'icon' => 'photo',
                'group' => 'T-shirts and printing',
                'faq' => [
                    ['Can I change the shirt color?', 'Yes. Pick any color, and the shirt and its shading update right away.'],
                    ['What file should I use for the design?', 'A PNG or SVG with a transparent background. A JPG shows its background as a box on the shirt unless you remove it first with the background remover.'],
                    ['What is the dashed box?', 'It marks a typical chest print area as a guide for placement. It isn\'t included in the saved mockup.'],
                    ['Can I use the mockup in my shop listings?', 'Yes. The shirt drawing was made for this site, and the design is yours, so you can use the saved picture wherever you like.'],
                ],
            ],
            'stl-viewer' => [
                'name' => 'STL Viewer',
                'title' => 'STL Viewer Online',
                'seo_title' => 'STL Viewer – View 3D Models Online with Size and Volume',
                'seo_description' => 'Open an STL file in your browser and spin, zoom and inspect the 3D model. See its size, triangle count, volume and estimated PLA weight. Free, no upload.',
                'summary' => 'Spin and zoom an STL file and see its size, volume and estimated weight.',
                'widget' => 'stl',
                'downloads' => false,
                'icon' => 'cube',
                'group' => 'CNC and 3D printing',
                'faq' => [
                    ['Is the STL file uploaded?', 'No. The file is read and shown by your own browser, so even large models stay private.'],
                    ['What units does the size use?', 'STL files don\'t store units. Most 3D printing models are in millimeters, so the size is usually millimeters.'],
                    ['How is the volume worked out?', 'From the model\'s triangles, which is accurate for a closed (watertight) model. The weight shown assumes a solid PLA print; real prints with infill weigh less.'],
                    ['Can it open 3MF or OBJ files?', 'Not yet; it reads STL files. Our guide on 3MF vs STL explains how the formats differ.'],
                ],
            ],
            'gcode-viewer' => [
                'name' => 'G-code Viewer',
                'title' => 'G-code Viewer Online',
                'seo_title' => 'G-code Viewer – Preview 3D Prints and CNC Toolpaths Online',
                'seo_description' => 'Open a G-code file in your browser to check a 3D print layer by layer, or preview a CNC or laser toolpath from above, with the work area and filament used.',
                'summary' => 'Step through a 3D print layer by layer, or preview a CNC toolpath.',
                'widget' => 'gcode',
                'downloads' => false,
                'icon' => 'code',
                'group' => 'CNC and 3D printing',
                'faq' => [
                    ['Which G-code files does it read?', 'Files from 3D printer slicers such as Cura, PrusaSlicer and Bambu Studio, and from CNC and laser CAM programs. It reads straight moves and arcs in millimeters or inches.'],
                    ['How does it tell a 3D print from a CNC file?', 'If the file pushes filament (E values), it\'s shown as a print with a layer slider. Otherwise it\'s shown as a toolpath, colored by depth.'],
                    ['Does it estimate print time?', 'No. Machines accelerate and slow down in ways the file alone doesn\'t show, so your slicer\'s estimate is more reliable.'],
                    ['Is my file uploaded?', 'No. The file is read in your browser and never leaves your device.'],
                ],
            ],
            'text-to-svg' => [
                'name' => 'Text to SVG',
                'title' => 'Text to SVG Converter',
                'seo_title' => 'Text to SVG Converter – Cut-Ready Text in Script and Stencil Fonts',
                'seo_description' => 'Turn text into an SVG or DXF cut file in script, bold or stencil fonts. Weld script letters into one shape, then download. Fonts allow commercial use.',
                'summary' => 'Type a name or phrase and get cut-ready outlines in script, bold or stencil fonts.',
                'widget' => 'text',
                'icon' => 'scissors',
                'group' => 'Laser and cutting',
                'faq' => [
                    ['Can I sell things I make with these fonts?', 'Yes. The fonts are under the SIL Open Font License or the Apache License, which allow commercial use of the things you make with them.'],
                    ['What does weld do?', 'In script fonts, letters overlap where they join. Welding merges them into one outline, so the cutter follows the outside edge instead of cutting through each letter where they touch.'],
                    ['Should I use SVG or DXF?', 'SVG for Cricut, Silhouette, Glowforge and most laser software; DXF for CNC, plasma and CAD programs. Both are sized to the finished width you enter.'],
                    ['Why are some characters missing?', 'Each font covers the Latin alphabet, numbers and common punctuation. Symbols or letters a font doesn\'t include are left out, and the tool tells you which.'],
                ],
            ],
        ];
    }

    /**
     * Who may download what, and how long the wait is. Paid members skip both the wait and the limit;
     * staff get no limit but see the signed-in wait, so they can check what visitors see.
     *
     * @return array{tier: string, wait: int, limit: int|null}
     */
    public static function allowance(?\App\Models\User $user): array
    {
        if ($user?->isMember()) {
            return ['tier' => 'member', 'wait' => 0, 'limit' => null];
        }
        if ($user) {
            return [
                'tier' => 'account',
                'wait' => max(0, (int) setting('tools_account_wait', 5)),
                'limit' => $user->isStaff() ? null : max(1, (int) setting('tools_account_daily_limit', 50)),
            ];
        }

        return [
            'tier' => 'guest',
            'wait' => max(0, (int) setting('tools_guest_wait', 15)),
            'limit' => max(1, (int) setting('tools_guest_daily_limit', 5)),
        ];
    }

    /** Today's download count key for this visitor (user id, or a hashed IP for guests). */
    public static function usageKey(?\App\Models\User $user, ?string $ip): string
    {
        $who = $user ? 'u'.$user->id : 'g'.substr(hash_hmac('sha256', (string) $ip, (string) config('app.key')), 0, 24);

        return 'tool_uses:'.now()->toDateString().':'.$who;
    }

    public static function find(string $slug): ?array
    {
        $tool = static::all()[$slug] ?? null;

        return $tool ? ['slug' => $slug] + $tool : null;
    }

    public static function slugs(): array
    {
        return array_keys(static::all());
    }
}
