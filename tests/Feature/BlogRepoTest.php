<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\Post;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Blog articles kept in content/blog/ (written by the scheduled blog task): blog:sync and blog:check. */
class BlogRepoTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private array $images = ['zz-test-hero.jpg', 'zz-test-one.jpg', 'zz-test-two.jpg'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        Storage::fake('public');
        $this->dir = sys_get_temp_dir().'/blogrepo-'.uniqid();
        File::ensureDirectoryExists($this->dir.'/posts');
        File::ensureDirectoryExists(public_path('images/blog'));
        foreach ($this->images as $img) {
            file_put_contents(public_path('images/blog/'.$img), str_repeat('x', 2048));
        }
        file_put_contents($this->dir.'/images.json', json_encode(array_fill_keys($this->images, [
            'source' => 'https://commons.wikimedia.org/wiki/File:Example.jpg', 'author' => 'Jane Doe', 'license' => 'CC BY-SA 4.0',
        ])));
    }

    protected function tearDown(): void
    {
        foreach ($this->images as $img) {
            @unlink(public_path('images/blog/'.$img));
        }
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function article(array $overrides = [], ?string $body = null): array
    {
        $meta = array_replace([
            'slug' => 'free-stl-files-for-miniatures',
            'title' => 'Free STL Files for Miniatures: Where to Find Them and How to Print Them',
            'seo_title' => 'Free STL Files for Miniatures: Where to Find Them',
            'description' => str_pad('Where to find free STL files for miniatures, how to check the license, and the printer settings that turn a download into a clean tabletop model', 155, '.'),
            'category' => 'Tabletop Miniatures',
            'date' => now()->subDay()->toDateString(),
            'keywords' => ['free stl files for miniatures', 'free miniature stl files', 'free dnd stl files', 'free dnd mini stl files', 'free resin stl files'],
            'hero' => ['file' => 'zz-test-hero.jpg', 'alt' => 'A resin printer', 'credit' => 'Photo: Jane Doe / Wikimedia Commons, CC BY-SA 4.0'],
            'faq' => [
                ['question' => 'Are free STL files legal to print?', 'answer' => 'Yes, when the license allows it.'],
                ['question' => 'Can I sell prints?', 'answer' => 'Only if the license says so.'],
                ['question' => 'What scale are minis?', 'answer' => 'Most are 28 to 32 mm.'],
                ['question' => 'Resin or FDM?', 'answer' => 'Resin shows finer detail.'],
            ],
        ], $overrides);

        $site = 'https://makerdownloads.com';
        $filler = str_repeat('<p>'.str_repeat('Printing tabletop models at home takes patience, good supports and a little practice. ', 10).'</p>', 3);
        $sections = '';
        foreach (['Where can you find free STL files for miniatures?', 'How do licenses work?', 'Which printer is better?', 'How do you add supports?', 'How do you clean prints?', 'How do you paint them?'] as $i => $h) {
            $sections .= '<h2 id="section-'.$i.'">'.$h.'</h2>'.$filler;
        }
        $body ??= '<p>You can download <strong>free STL files for miniatures</strong> from libraries like ours.</p>'
            .'<aside class="quick-answer"><p><strong>Quick answer:</strong> pick a free file, check its license, print it on resin.</p></aside>'
            .'<figure><img src="/images/blog/zz-test-one.jpg" alt="Printed minis" loading="lazy"><figcaption>Photo: Jane Doe / Wikimedia Commons, CC BY-SA 4.0</figcaption></figure>'
            .$sections
            .'<div class="table-wrap"><table><thead><tr><th>Printer</th><th>Detail</th></tr></thead><tbody><tr><td>Resin</td><td>High</td></tr></tbody></table></div>'
            .'<figure><img src="/images/blog/zz-test-two.jpg" alt="Painted minis" loading="lazy"><figcaption>Photo: Jane Doe / Wikimedia Commons, CC BY-SA 4.0</figcaption></figure>'
            .'<p>Browse <a href="'.$site.'/category/tabletop-miniatures">miniatures</a>, <a href="'.$site.'/category/bases">bases</a>, '
            .'<a href="'.$site.'/category/terrain-scenery">terrain</a>, <a href="'.$site.'/download/adventurers-bundle">a bundle</a>, '
            .'<a href="'.$site.'/latest">new files</a> and <a href="'.$site.'/blog">the blog</a>. Sources: '
            .'<a href="https://creativecommons.org/licenses/">Creative Commons</a>, <a href="https://www.osha.gov/">OSHA</a>, '
            .'<a href="https://www.epa.gov/">EPA</a>.</p>';

        file_put_contents($this->dir.'/posts.json', json_encode([$meta]));
        file_put_contents($this->dir.'/posts/'.$meta['slug'].'.html', $body);

        return $meta;
    }

    public function test_a_valid_article_passes_the_check_including_the_sanitizer_round_trip(): void
    {
        $this->article();

        $this->artisan('blog:check', ['slug' => 'free-stl-files-for-miniatures', '--path' => $this->dir])
            ->expectsOutputToContain('Problems: 0')
            ->assertSuccessful();
    }

    public function test_the_check_reports_missing_pieces(): void
    {
        $this->article(['seo_title' => 'Free STL Files for Miniatures in 2026: The Complete Guide to Finding Them', 'faq' => []],
            '<p>Short body with no keyword.</p><table><tr><td>x</td></tr></table>');

        $this->artisan('blog:check', ['--all' => true, '--path' => $this->dir])
            ->expectsOutputToContain('seo_title is')
            ->expectsOutputToContain('contains a year')
            ->expectsOutputToContain('FAQ needs 4-8')
            ->expectsOutputToContain('bold the primary keyword')
            ->expectsOutputToContain('Quick answer')
            ->expectsOutputToContain('table-wrap')
            ->assertFailed();
    }

    public function test_sync_publishes_the_article_and_the_page_shows_toc_faq_and_photos(): void
    {
        $meta = $this->article();

        $this->artisan('blog:sync', ['--path' => $this->dir])->expectsOutputToContain('1 new, 0 updated')->assertSuccessful();

        $post = Post::where('slug', $meta['slug'])->firstOrFail();
        $this->assertSame('published', $post->status);
        $this->assertSame('blog/zz-test-hero.jpg', $post->image);
        $this->assertSame($meta['description'], $post->seo_description);
        $this->assertSame('Tabletop Miniatures', $post->category->name);
        Storage::disk('public')->assertExists('blog/zz-test-hero.jpg');

        $this->get('/blog/'.$meta['slug'])->assertOk()
            ->assertSee('In this article')
            ->assertSee('href="#section-0"', false)
            ->assertSee('id="section-0"', false)
            ->assertSee('class="quick-answer"', false)
            ->assertSee('src="/images/blog/zz-test-one.jpg"', false)
            ->assertSee('Are free STL files legal to print?')
            ->assertSee('"@type":"FAQPage"', false);
        $this->get('/blog')->assertOk()->assertSee($meta['title']);
    }

    public function test_sync_is_idempotent_and_updates_only_what_changed(): void
    {
        $meta = $this->article();
        $this->artisan('blog:sync', ['--path' => $this->dir])->assertSuccessful();
        $first = Post::where('slug', $meta['slug'])->firstOrFail();

        $this->artisan('blog:sync', ['--path' => $this->dir])->expectsOutputToContain('0 new, 0 updated')->assertSuccessful();

        $this->article(['title' => 'Free STL Files for Miniatures: A Practical Guide']);
        $this->artisan('blog:sync', ['--path' => $this->dir])->expectsOutputToContain('0 new, 1 updated')->assertSuccessful();
        $updated = $first->fresh();
        $this->assertSame('Free STL Files for Miniatures: A Practical Guide', $updated->title);
        $this->assertTrue($first->published_at->equalTo($updated->published_at), 'publish time kept');
    }

    public function test_sync_leaves_admin_posts_and_deleted_posts_alone_and_can_unpublish(): void
    {
        $admin = Post::create(['title' => 'Written in the admin', 'slug' => 'written-in-the-admin', 'body' => '<p>Hi</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        $meta = $this->article();
        $this->artisan('blog:sync', ['--path' => $this->dir])->assertSuccessful();

        $this->article(['status' => 'draft']);
        $this->artisan('blog:sync', ['--path' => $this->dir])->assertSuccessful();
        $this->get('/blog/'.$meta['slug'])->assertNotFound();
        $this->assertSame('Written in the admin', $admin->fresh()->title);

        Post::where('slug', $meta['slug'])->first()->delete();
        $this->article();
        $this->artisan('blog:sync', ['--path' => $this->dir])->expectsOutputToContain('left alone')->assertSuccessful();
        $this->assertNull(Post::where('slug', $meta['slug'])->first());
        $this->assertSame(1, BlogCategory::count());
    }

    public function test_sync_is_a_no_op_without_a_posts_file(): void
    {
        $this->artisan('blog:sync', ['--path' => $this->dir.'/missing'])->expectsOutputToContain('nothing to sync')->assertSuccessful();
    }
}
