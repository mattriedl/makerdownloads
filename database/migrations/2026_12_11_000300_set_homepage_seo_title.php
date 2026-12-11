<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;

/**
 * makerdownloads.com: give the homepage a keyword title and meta description so it stops
 * showing as the bare site name in Google. Only fills the settings while they are empty,
 * so anything set in the admin (Settings > SEO) is left alone. Runs only on the
 * makerdownloads.com install (APP_URL), so tests and copies of the script for other sites skip it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $settings = app(Settings::class);

        if (blank($settings->get('seo_home_title'))) {
            $settings->set('seo_home_title', 'Free STL Miniatures, SVG Files & T-Shirt Designs | MakerDownloads', 'seo');
        }

        if (blank($settings->get('seo_home_description'))) {
            $settings->set('seo_home_description', 'Download free 3D-printable STL miniatures and terrain, SVG and laser-cut files, alphabets and print-ready t-shirt designs. New maker files added every day.', 'seo');
        }
    }

    public function down(): void
    {
        // Editable in the admin; nothing to undo.
    }
};
