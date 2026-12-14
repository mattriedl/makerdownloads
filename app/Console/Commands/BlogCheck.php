<?php

namespace App\Console\Commands;

use App\Support\BlogRepo;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Checks blog articles in content/blog/ against docs/blog/WRITING-GUIDE.md before they are pushed.
 *
 *   php artisan blog:check <slug>          one article (add --live to test every link on the live site)
 *   php artisan blog:check --all           every article in posts.json
 *
 * Ends with "Problems: N". Problems block publishing; warnings are worth fixing.
 */
class BlogCheck extends Command
{
    protected $signature = 'blog:check {slug?} {--all} {--live : Also request every internal and external link} {--site=https://makerdownloads.com} {--path= : Articles folder (default content/blog)}';

    protected $description = 'Check blog articles in content/blog/ against the writing guide';

    public const CATEGORIES = ['3D Printing', 'Tabletop Miniatures', 'CNC & Laser', 'Crafts & Print Designs', 'Guides & How-Tos'];

    /** Never write about these (weapons and parts). */
    private const BANNED = ['glock', 'ghost gun', 'auto sear', 'lower receiver', 'frt', 'firearm', 'suppressor', 'silencer'];

    private int $problems = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $repo = new BlogRepo($this->option('path') ?: base_path('content/blog'));
        if (! $repo->exists()) {
            $this->error('content/blog/posts.json not found.');

            return self::FAILURE;
        }
        $posts = $repo->posts();
        $site = rtrim((string) $this->option('site'), '/');

        $slugs = $this->option('all') ? array_column($posts, 'slug') : array_filter([$this->argument('slug')]);
        if (! $slugs && ! $this->option('all')) {
            $this->error('Give a slug or --all.');

            return self::FAILURE;
        }

        // Primary keywords must be unique across articles.
        $primaries = [];
        foreach ($posts as $p) {
            $primary = Str::lower(trim((string) ($p['keywords'][0] ?? '')));
            if ($primary !== '' && isset($primaries[$primary])) {
                $this->problem($p['slug'], "primary keyword \"{$primary}\" is already used by {$primaries[$primary]}");
            }
            $primaries[$primary] = $p['slug'];
        }
        $dupes = array_diff_assoc(array_column($posts, 'slug'), array_unique(array_column($posts, 'slug')));
        foreach ($dupes as $dupe) {
            $this->problem($dupe, 'slug appears more than once in posts.json');
        }

        foreach ($slugs as $slug) {
            $meta = $repo->find($slug);
            if (! $meta) {
                $this->problem($slug, 'not in content/blog/posts.json');

                continue;
            }
            $this->checkPost($repo, $meta, $site);
        }

        $this->newLine();
        $this->line('Checked '.count($slugs)." article(s). Warnings: {$this->warnings}");
        $this->line("Problems: {$this->problems}");

        return $this->problems ? self::FAILURE : self::SUCCESS;
    }

    private function checkPost(BlogRepo $repo, array $meta, string $site): void
    {
        $slug = $meta['slug'];
        $this->line("== {$slug}");
        $images = $repo->images();
        $keywords = array_values(array_filter(array_map('trim', (array) ($meta['keywords'] ?? []))));
        $primary = Str::lower($keywords[0] ?? '');

        // ---- metadata
        $seoTitle = (string) ($meta['seo_title'] ?? '');
        $desc = (string) $meta['description'];
        if ($seoTitle === '') {
            $this->problem($slug, 'seo_title is missing');
        } elseif (mb_strlen($seoTitle) > 60) {
            $this->problem($slug, 'seo_title is '.mb_strlen($seoTitle).' characters (max 60)');
        }
        if (mb_strlen($meta['title']) > 90) {
            $this->problem($slug, 'title is over 90 characters');
        }
        $dl = mb_strlen($desc);
        if ($dl < 150 || $dl > 160) {
            $this->problem($slug, "description is {$dl} characters (150-160)");
        }
        if (mb_strlen((string) ($meta['excerpt'] ?? $desc)) > 300) {
            $this->problem($slug, 'excerpt is over 300 characters');
        }
        if (! in_array($meta['category'] ?? '', self::CATEGORIES, true)) {
            $this->problem($slug, 'category must be one of: '.implode(', ', self::CATEGORIES));
        }
        if (count($keywords) < 5 || count($keywords) > 10) {
            $this->problem($slug, 'keywords: 1 primary + 4-9 secondary (5-10 total); found '.count($keywords));
        }
        foreach ($keywords as $k) {
            if ($k !== Str::lower($k)) {
                $this->warn_($slug, "keyword \"{$k}\" should be lowercase");
            }
        }
        foreach (['slug' => $slug, 'title' => $meta['title'], 'seo_title' => $seoTitle, 'description' => $desc, 'keywords' => implode(' | ', $keywords)] as $field => $value) {
            if (preg_match('/\b(19|20)\d{2}\b/', $value)) {
                $this->problem($slug, "{$field} contains a year (content must be evergreen)");
            }
        }
        $all = Str::lower($meta['title'].' '.implode(' ', $keywords));
        foreach (self::BANNED as $word) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/', $all)) {
                $this->problem($slug, "banned topic (\"{$word}\"): no weapons or weapon parts");
            }
        }
        if ($primary !== '' && ! Str::contains(Str::lower($meta['title'].' '.$seoTitle), $this->stem($primary))) {
            $this->warn_($slug, 'primary keyword is not in the title or seo_title');
        }

        // ---- FAQ
        $faq = (array) ($meta['faq'] ?? []);
        if (count($faq) < 4 || count($faq) > 8) {
            $this->problem($slug, 'FAQ needs 4-8 questions; found '.count($faq));
        }
        foreach ($faq as $q) {
            if (blank($q['question'] ?? null) || blank($q['answer'] ?? null)) {
                $this->problem($slug, 'FAQ entry without question or answer');
            } elseif (! str_ends_with(trim($q['question']), '?')) {
                $this->warn_($slug, "FAQ question should end with \"?\": {$q['question']}");
            }
            if (($q['answer'] ?? '') !== strip_tags((string) ($q['answer'] ?? ''))) {
                $this->problem($slug, 'FAQ answers are plain text (no HTML)');
            }
        }

        // ---- hero image
        $hero = $meta['hero'] ?? [];
        if (blank($hero['file'] ?? null)) {
            $this->problem($slug, 'hero.file is missing');
        } else {
            $this->checkImageFile($slug, $hero['file'], $images);
            if (blank($hero['credit'] ?? null)) {
                $this->problem($slug, 'hero.credit is missing');
            }
        }

        // ---- body
        $html = $repo->body($slug);
        if ($html === null) {
            $this->problem($slug, "content/blog/posts/{$slug}.html is missing");

            return;
        }
        foreach (['<!--', 'TODO', 'lorem ipsum', '[citation', 'as an ai', 'IMG:'] as $marker) {
            if (Str::contains($html, $marker, true)) {
                $this->problem($slug, "leftover marker or template text: \"{$marker}\"");
            }
        }

        $xp = $this->dom($html);
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)))));
        $words = str_word_count($text);
        if ($words < 1800 || $words > 3000) {
            $this->problem($slug, "body is {$words} words (1,800-3,000)");
        }
        if ($xp->query('//h1')->length) {
            $this->problem($slug, 'no <h1> in the body (the page title is the H1)');
        }

        // Lede: primary keyword bolded within the first 100 words.
        $first100 = Str::lower(implode(' ', array_slice(explode(' ', $text), 0, 100)));
        $bolded = false;
        foreach ($xp->query('//strong|//b') as $b) {
            $bt = Str::lower($b->textContent);
            if (Str::contains($bt, $this->stem($primary)) && Str::contains($first100, $bt)) {
                $bolded = true;
                break;
            }
        }
        if (! $bolded) {
            $this->problem($slug, 'bold the primary keyword (<strong>) in the first 100 words');
        }
        if (! $xp->query('//aside[contains(concat(" ", normalize-space(@class), " "), " quick-answer ")]')->length) {
            $this->problem($slug, 'missing the Quick answer callout (<aside class="quick-answer">)');
        }

        // H2s
        $h2s = $xp->query('//h2');
        if ($h2s->length < 6 || $h2s->length > 12) {
            $this->problem($slug, "needs 6-12 H2 sections; found {$h2s->length}");
        }
        $ids = [];
        $kwInH2 = false;
        foreach ($h2s as $h2) {
            /** @var DOMElement $h2 */
            $id = $h2->getAttribute('id');
            if ($id === '' || ! preg_match('/^[a-z0-9-]+$/', $id)) {
                $this->problem($slug, "H2 \"{$h2->textContent}\" needs an id (lowercase-hyphenated)");
            } elseif (in_array($id, $ids, true)) {
                $this->problem($slug, "duplicate H2 id \"{$id}\"");
            }
            $ids[] = $id;
            if (Str::contains(Str::lower($h2->textContent), $this->stem($primary))) {
                $kwInH2 = true;
            }
        }
        if ($h2s->length && ! $kwInH2) {
            $this->warn_($slug, 'primary keyword is in none of the H2s');
        }
        if (in_array('faq', $ids, true)) {
            $this->problem($slug, 'the FAQ comes from posts.json "faq"; do not write an FAQ section in the body');
        }

        // Table
        if (! $xp->query('//table[.//th]')->length) {
            $this->problem($slug, 'needs at least one comparison table with <th> headers');
        }
        foreach ($xp->query('//table') as $table) {
            if (! ($table->parentNode instanceof DOMElement && str_contains($table->parentNode->getAttribute('class'), 'table-wrap'))) {
                $this->problem($slug, 'wrap every <table> in <div class="table-wrap"> (scrolls on phones)');
            }
        }

        // In-article photos
        $figures = 0;
        foreach ($xp->query('//img') as $img) {
            /** @var DOMElement $img */
            $src = $img->getAttribute('src');
            if (! preg_match('#^/images/blog/[a-z0-9-]+\.jpg$#', $src)) {
                $this->problem($slug, "image src must be /images/blog/<file>.jpg: {$src}");

                continue;
            }
            $this->checkImageFile($slug, basename($src), $images);
            if (trim($img->getAttribute('alt')) === '') {
                $this->problem($slug, "image {$src} needs alt text");
            }
            $fig = $img->parentNode;
            $cap = $fig instanceof DOMElement && $fig->nodeName === 'figure' ? $fig->getElementsByTagName('figcaption')->item(0) : null;
            if (! $cap || trim($cap->textContent) === '') {
                $this->problem($slug, "image {$src} must sit in a <figure> with a <figcaption> that credits it");
            } else {
                $figures++;
            }
        }
        if ($figures < 2) {
            $this->problem($slug, "needs at least 2 in-article photos (found {$figures})");
        }

        // Links
        $internal = $external = [];
        foreach ($xp->query('//a[@href]') as $a) {
            /** @var DOMElement $a */
            $href = $a->getAttribute('href');
            if (str_starts_with($href, '#')) {
                continue;
            }
            if (str_starts_with($href, '/')) {
                $this->problem($slug, "use absolute links ({$site}{$href}), not \"{$href}\"");

                continue;
            }
            if (str_starts_with($href, $site.'/') || $href === $site) {
                $internal[] = $href;
            } elseif (str_starts_with($href, 'https://')) {
                $external[] = $href;
            } else {
                $this->problem($slug, "link must be https: {$href}");
            }
        }
        $internal = array_values(array_unique($internal));
        $external = array_values(array_unique($external));
        if (count($internal) < 6) {
            $this->problem($slug, 'needs 6+ internal links; found '.count($internal));
        }
        $toLibrary = array_filter($internal, fn ($u) => Str::contains($u, ['/download/', '/category/']));
        if (count($toLibrary) < 3) {
            $this->problem($slug, 'link at least 3 relevant /download/ or /category/ pages');
        }
        $hosts = array_unique(array_map(fn ($u) => preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST)), $external));
        if (count($hosts) < 3) {
            $this->problem($slug, 'cite 3+ external sources on different sites; found '.count($hosts));
        }

        // The page prints the body through the site's HTML sanitizer: nothing important may be stripped.
        $clean = $this->dom(safe_html($html));
        foreach (['//h2[@id]' => 'H2 ids', '//img' => 'images', '//table' => 'tables', '//a[@href]' => 'links', '//aside' => 'callouts', '//figcaption' => 'captions'] as $q => $what) {
            if ($clean->query($q)->length !== $xp->query($q)->length) {
                $this->problem($slug, "the site's sanitizer strips some {$what}: use only the markup in WRITING-GUIDE.md");
            }
        }

        if ($this->option('live')) {
            foreach ($internal as $u) {
                $this->checkUrl($slug, $u, true);
            }
            foreach ($external as $u) {
                $this->checkUrl($slug, $u, false);
            }
        }

        $this->line("   {$words} words, {$h2s->length} H2, {$figures} photos, ".count($internal).' internal / '.count($hosts).' external sources, '.count($faq).' FAQ');
    }

    private function checkImageFile(string $slug, string $file, array $images): void
    {
        $path = public_path('images/blog/'.$file);
        if (! is_file($path)) {
            $this->problem($slug, "image public/images/blog/{$file} not found");

            return;
        }
        if (filesize($path) > 400 * 1024) {
            $this->problem($slug, "image {$file} is ".round(filesize($path) / 1024).' KB (max 400 KB; resize to 1600px wide or less)');
        }
        $info = $images[$file] ?? null;
        foreach (['source', 'author', 'license'] as $key) {
            if (blank($info[$key] ?? null)) {
                $this->problem($slug, "content/blog/images.json: \"{$file}\" needs \"{$key}\"");
            }
        }
    }

    private function checkUrl(string $slug, string $url, bool $internal): void
    {
        try {
            $r = Http::timeout(20)->withHeaders(['User-Agent' => 'Mozilla/5.0 (MakerDownloads blog link check)'])
                ->withOptions(['allow_redirects' => ! $internal])->get($url);
            $code = $r->status();
        } catch (\Throwable $e) {
            $code = 0;
        }
        if ($internal && $code !== 200) {
            $this->problem($slug, "internal link returns HTTP {$code}: {$url}");
        } elseif (! $internal && ($code === 0 || $code === 404 || $code === 410 || $code >= 500)) {
            $this->warn_($slug, "external link returns HTTP {$code}: {$url} (check it in a browser)");
        }
    }

    /** "free stl files" also matches "free STL file". */
    private function stem(string $phrase): string
    {
        return preg_replace('/s$/', '', $phrase);
    }

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_NOERROR);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    private function problem(string $slug, string $msg): void
    {
        $this->problems++;
        $this->line("   PROBLEM [{$slug}] {$msg}");
    }

    private function warn_(string $slug, string $msg): void
    {
        $this->warnings++;
        $this->line("   warning [{$slug}] {$msg}");
    }
}
