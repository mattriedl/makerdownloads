<?php

namespace App\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;

/** Loads the legal pages kept in tools/legal/*.html into the pages table (see tools/legal/README.md). */
class LoadLegalPages extends Command
{
    protected $signature = 'pages:load-legal
        {--dry-run : Show what would change}
        {--only= : Comma-separated slugs to load, e.g. cookie-policy,privacy-policy}
        {--existing : Only update pages that already exist}';

    protected $description = 'Load About, Privacy, Terms, DMCA and Cookie pages from tools/legal';

    /** slug => [file, title, SEO title (≤70; the layout adds " | site name"), SEO description (150–160)] */
    private const PAGES = [
        'about' => ['about.html', 'About Us', 'About Us – Free 3D Printing and Design Files',
            'MakerDownloads.com is a free library of 3D-printable miniatures, terrain, t-shirt designs and graphics, with clear file details and links checked every night.'],
        'privacy-policy' => ['privacy-policy.html', 'Privacy Policy', 'Privacy Policy',
            'How MakerDownloads.com collects, uses and protects your information, which partners we share it with, how long we keep it and how to exercise your rights.'],
        'terms-of-service' => ['terms-of-service.html', 'Terms of Service', 'Terms of Service',
            'The rules for using MakerDownloads.com: file licenses, accounts, Premium memberships, fair use of downloads, advertising, disclaimers and limits of liability.'],
        'dmca' => ['dmca.html', 'DMCA Policy', 'DMCA and Copyright Policy',
            'How to report files on MakerDownloads.com that infringe your copyright or license, what a notice must include, counter-notices and our repeat infringer policy.'],
        'cookie-policy' => ['cookie-policy.html', 'Cookie Policy', 'Cookie Policy',
            'Which cookies MakerDownloads.com and its partners use for sign-in, security, advertising and analytics, what each one does and how to control or block them.'],
    ];

    public function handle(): int
    {
        $email = (string) (setting('site_email') ?: 'admin@'.parse_url(config('app.url'), PHP_URL_HOST));
        $updated = now()->format('F j, Y');

        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));

        foreach (self::PAGES as $slug => [$file, $title, $seoTitle, $seoDescription]) {
            if ($only && ! in_array($slug, $only, true)) {
                continue;
            }
            if ($this->option('existing') && ! Page::where('slug', $slug)->exists()) {
                continue;
            }
            $html = file_get_contents(base_path('tools/legal/'.$file));
            $body = strtr($html, ['{{site_email}}' => e($email), '{{updated}}' => $updated]);
            $page = Page::firstOrNew(['slug' => $slug]);
            $this->line(sprintf('%-18s %s (%d words)', $slug, $page->exists ? 'update' : 'create', str_word_count(strip_tags($body))));
            if ($this->option('dry-run')) {
                continue;
            }
            $page->forceFill([
                'title' => $title,
                'body' => $body,
                'seo_title' => $seoTitle,
                'seo_description' => $seoDescription,
                'is_active' => true,
            ])->save();
        }

        return self::SUCCESS;
    }
}
