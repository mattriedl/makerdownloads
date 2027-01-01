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
                'group' => 'Images and printing',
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
                'group' => 'Images and printing',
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
                'group' => 'Images and printing',
                'faq' => [
                    ['Does changing the DPI reduce quality?', 'No. Changing only the DPI of a PNG or JPG rewrites a setting in the file and keeps every pixel. Only resizing adds or removes pixels.'],
                    ['How do I make an image 300 DPI?', 'Drop it in, set DPI to 300 and download. If it then prints too small, it doesn\'t have enough pixels for that size at 300 DPI, and enlarging won\'t add real detail.'],
                    ['How many pixels do I need for a 12-inch print?', 'At 300 DPI, 12 inches times 300 is 3,600 pixels. At 150 DPI, it\'s 1,800 pixels.'],
                    ['Is DPI the same as PPI?', 'For digital images, people use both to mean pixels per inch. Strictly, DPI describes printer dots and PPI describes image pixels, but image files store a single number either way.'],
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
