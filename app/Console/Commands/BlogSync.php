<?php

namespace App\Console\Commands;

use App\Models\BlogCategory;
use App\Models\Post;
use App\Support\BlogRepo;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Publishes the blog articles kept in the repository (content/blog/) into the posts table.
 *
 * The scheduled blog task writes an article as files and pushes them to main; the deploy runs
 * this command, so a push is all it takes to publish. Only posts whose slug is in
 * content/blog/posts.json are touched: posts written in the admin are never changed. A post is
 * only saved when something actually changed, so re-running it on every deploy is harmless
 * (and the model's own hooks ping IndexNow only for new or changed posts).
 */
class BlogSync extends Command
{
    protected $signature = 'blog:sync {--dry-run : Show what would change without saving} {--path= : Articles folder (default content/blog)}';

    protected $description = 'Create or update the blog posts kept in content/blog/ (runs on every deploy)';

    public function handle(): int
    {
        $repo = new BlogRepo($this->option('path') ?: base_path('content/blog'));
        if (! $repo->exists()) {
            $this->line('No content/blog/posts.json; nothing to sync.');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry-run');
        $tz = (string) config('app.timezone');
        $created = $updated = 0;

        foreach ($repo->posts() as $meta) {
            $slug = $meta['slug'];
            $body = $repo->body($slug);
            if ($body === null) {
                $this->error("[{$slug}] missing content/blog/posts/{$slug}.html; skipped.");

                continue;
            }

            $post = Post::withTrashed()->firstOrNew(['slug' => $slug]);
            if ($post->trashed()) {
                $this->warn("[{$slug}] was deleted in the admin; left alone.");

                continue;
            }

            $category = null;
            if (filled($meta['category'] ?? null)) {
                $category = BlogCategory::firstWhere('name', $meta['category']);
                if (! $category && ! $dry) {
                    $category = BlogCategory::create(['name' => $meta['category'], 'slug' => Str::slug($meta['category'])]);
                }
            }

            $publishAt = Carbon::parse($meta['date'].' 06:00', $tz)->utc();
            $status = ($meta['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

            $post->fill([
                'title' => $meta['title'],
                'excerpt' => $meta['excerpt'] ?? $meta['description'],
                'body' => $body,
                'faq' => array_values($meta['faq'] ?? []),
                'image_credit' => $meta['hero']['credit'] ?? null,
                'status' => $status,
                'seo_title' => $meta['seo_title'] ?? null,
                'seo_description' => $meta['description'],
                'blog_category_id' => $category?->id,
            ]);
            // Keep the original publish time once a post is live, unless the date itself changed.
            if (! $post->published_at || $post->published_at->setTimezone($tz)->toDateString() !== $meta['date']) {
                $post->published_at = $publishAt;
            }

            $hero = $meta['hero']['file'] ?? null;
            if ($hero) {
                $target = 'blog/'.$hero;
                $source = public_path('images/blog/'.$hero);
                if (! is_file($source)) {
                    $this->error("[{$slug}] hero image public/images/blog/{$hero} not found; post left without it.");
                } else {
                    $disk = Storage::disk('public');
                    if (! $dry && (! $disk->exists($target) || $disk->size($target) !== filesize($source))) {
                        $disk->put($target, file_get_contents($source));
                    }
                    $post->image = $target;
                }
            }

            if (! $post->exists) {
                $created++;
                $this->info("[{$slug}] new post".($dry ? ' (dry run)' : ''));
            } elseif ($post->isDirty()) {
                $updated++;
                $this->info("[{$slug}] updated: ".implode(', ', array_keys($post->getDirty())).($dry ? ' (dry run)' : ''));
            } else {
                continue;
            }

            if (! $dry) {
                $post->save();
            }
        }

        $this->line("Blog sync: {$created} new, {$updated} updated.");

        return self::SUCCESS;
    }
}
