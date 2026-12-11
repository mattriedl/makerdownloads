<?php

namespace App\Support;

/**
 * Logo and icon files bundled with each theme, in public/branding/{theme}/:
 *
 *   logo.svg              the logo for the theme's own background
 *   logo-dark.svg         for themes with a color mode (Midnight): the logo for dark mode
 *   favicon.svg, favicon-32.png, apple-touch-icon.png, icon-512.png
 *
 * They are used only where nothing is uploaded in Site settings > Branding; an uploaded
 * logo or favicon always wins. A missing file just means that theme has none.
 */
class Branding
{
    /** Public URL of a theme's bundled file, or null when the theme has none. */
    public static function url(string $theme, string $file): ?string
    {
        $path = 'branding/'.$theme.'/'.$file;

        return is_file(public_path($path)) ? asset($path) : null;
    }
}
