<?php

namespace App\Support;

use RuntimeException;

/**
 * Reads the blog articles kept in the repository:
 *   content/blog/posts.json         list of articles (metadata)
 *   content/blog/posts/<slug>.html  article body
 *   content/blog/images.json        credit and license for every image in public/images/blog/
 * See docs/blog/WRITING-GUIDE.md for the format.
 */
class BlogRepo
{
    public function __construct(private string $dir) {}

    public function exists(): bool
    {
        return is_file($this->dir.'/posts.json');
    }

    /** @return array<int, array<string, mixed>> */
    public function posts(): array
    {
        $posts = json_decode((string) file_get_contents($this->dir.'/posts.json'), true);
        if (! is_array($posts) || ! array_is_list($posts)) {
            throw new RuntimeException('content/blog/posts.json must be a JSON list of articles.');
        }
        foreach ($posts as $i => $post) {
            foreach (['slug', 'title', 'description', 'date'] as $key) {
                if (blank($post[$key] ?? null)) {
                    throw new RuntimeException("content/blog/posts.json entry {$i} has no \"{$key}\".");
                }
            }
            if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $post['slug'])) {
                throw new RuntimeException("Bad slug \"{$post['slug']}\" (lowercase letters, digits and hyphens only).");
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $post['date'])) {
                throw new RuntimeException("[{$post['slug']}] date must be YYYY-MM-DD.");
            }
        }

        return $posts;
    }

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        foreach ($this->posts() as $post) {
            if ($post['slug'] === $slug) {
                return $post;
            }
        }

        return null;
    }

    public function body(string $slug): ?string
    {
        $file = $this->dir.'/posts/'.$slug.'.html';

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    /** @return array<string, array<string, string>> */
    public function images(): array
    {
        $file = $this->dir.'/images.json';

        return is_file($file) ? (array) json_decode((string) file_get_contents($file), true) : [];
    }
}
