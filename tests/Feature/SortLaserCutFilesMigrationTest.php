<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Redirect;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SortLaserCutFilesMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
    }

    private function cat(string $name, string $parent): Category
    {
        $p = Category::firstOrCreate(['slug' => Str::slug($parent)], ['name' => $parent, 'is_active' => true]);

        return Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'parent_id' => $p->id, 'is_active' => true]);
    }

    private function item(int $id, string $title, Category $cat, array $extra = []): Item
    {
        $item = new Item(array_merge([
            'category_id' => $cat->id, 'title' => $title, 'slug' => Str::slug($title).'-'.$id,
            'short_description' => "{$title}: SVG, DXF graphics for design, craft and print projects.",
            'description' => "<p><strong>{$title}</strong> is a graphics pack from our ".e($cat->name)." collection. It contains 4 files in SVG, DXF format.</p>"
                ."<h2>What's included</h2><ul><li>Formats: SVG, DXF</li><li>Files: 4</li></ul>"
                .'<h2>How to use it</h2><p>Open the files in your design software, or in your cutting machine software for laser and craft projects.</p><p>Downloads come as a zip built for you on the spot.</p>',
            'file_type' => 'SVG, DXF, CDR', 'status' => 'published', 'published_at' => now()->subDay(),
            'seo_title' => "{$title} – Free Graphics",
            'seo_description' => "Download {$title}: SVG, DXF graphics for design, craft, laser cutting and print projects. Free download, ready to use in your favourite software.",
        ], $extra));
        $item->id = $id;
        $item->save();

        return $item;
    }

    private function migrate(string $url = 'https://makerdownloads.com'): array
    {
        config(['app.url' => $url]);
        $m = require database_path('migrations/2026_12_31_000100_sort_laser_cut_files.php');
        $m->up();

        return $m->log;
    }

    public function test_cut_files_move_to_laser_cut_files_with_cut_file_text(): void
    {
        $craft = $this->cat('Laser Cut & Craft', 'Graphics & Icons');
        $clip = $this->cat('Illustrations & Clip Art', 'Graphics & Icons');
        $fonts = $this->cat('Fonts & Alphabets', 'Graphics & Icons');
        foreach (['Pendants & Symbols', 'Animal Silhouettes', 'Frames & Signs', 'Christmas Ornaments', 'Mandalas & Medallions'] as $sub) {
            $this->cat($sub, 'Laser Cut Files');
        }
        $minis = $this->cat('Fantasy Heroes & NPCs', 'Tabletop Miniatures');

        $charms = $this->item(250, 'Laser Cut Charms Set', $craft);
        $lion = $this->item(180, 'Lion', $clip);
        $edited = $this->item(157, 'Bookmark', $craft, ['description' => '<p>Matt wrote this by hand.</p>', 'seo_title' => 'Bookmarks by hand']);
        $other = $this->item(86, 'Abstract Alphabet', $fonts);
        $renamed = $this->item(204, 'Arrows & Feathers (renamed)', $craft);
        $dup = $this->item(130, 'Board Game Bundle - Complete Pack', $minis);
        $keep = $this->item(149, 'CGTrader Tabletop Bundle', $minis);

        $log = $this->migrate();

        $charms->refresh();
        $this->assertSame('pendants-symbols', $charms->category->slug);
        $this->assertStringContainsString('is a cut file pack from our Pendants &amp; Symbols collection, for laser cutters and cutting machines. It contains 4 files in SVG, DXF format.', $charms->description);
        $this->assertStringContainsString('Cricut and Silhouette: upload the SVG (Silhouette Basic Edition: use the DXF)', $charms->description);
        $this->assertStringContainsString('CorelDRAW users can open the CDR file directly.', $charms->description);
        $this->assertSame('Laser Cut Charms Set – Free Laser Cut Files', $charms->seo_title);
        $this->assertStringStartsWith('Download Laser Cut Charms Set, free laser cut files in SVG, DXF, CDR format', $charms->seo_description);
        $this->assertGreaterThanOrEqual(150, mb_strlen($charms->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($charms->seo_description));
        $this->assertStringContainsString('free laser cut files (SVG, DXF, CDR)', $charms->short_description);

        $this->assertSame('animal-silhouettes', $lion->refresh()->category->slug);

        // Hand-edited text stays; the item still moves.
        $edited->refresh();
        $this->assertSame('<p>Matt wrote this by hand.</p>', $edited->description);
        $this->assertSame('Bookmarks by hand', $edited->seo_title);
        $this->assertArrayHasKey(157, $log['text_kept']);

        // Not in the list, or changed since the review: left alone.
        $this->assertSame($fonts->id, $other->refresh()->category_id);
        $this->assertSame($craft->id, $renamed->refresh()->category_id);
        $this->assertArrayHasKey(204, $log['skipped']);

        // New sub-categories exist; the emptied clip-art one is switched off and redirects.
        $this->assertTrue(Category::where('slug', 'gifts-accessories')->exists());
        $this->assertFalse((bool) $clip->refresh()->is_active);
        $this->assertSame('/category/graphics-icons', Redirect::where('from_path', '/category/illustrations-clip-art')->value('to_url'));
        // Laser Cut & Craft still holds the renamed item, so it stays on.
        $this->assertTrue((bool) $craft->refresh()->is_active);

        // The near-duplicate is a draft that redirects to the fuller bundle.
        $this->assertSame('draft', $dup->refresh()->status);
        $this->assertSame('published', $keep->refresh()->status);
        $this->assertSame('/download/'.$keep->slug, Redirect::where('from_path', '/download/'.$dup->slug)->value('to_url'));
        $this->get('/download/'.$dup->slug)->assertRedirect('/download/'.$keep->slug);
        $this->get('/category/illustrations-clip-art')->assertRedirect('/category/graphics-icons');

        // Category counts follow.
        $this->assertSame(1, Category::where('slug', 'pendants-symbols')->value('items_count'));
    }

    public function test_other_installs_are_left_alone(): void
    {
        $craft = $this->cat('Laser Cut & Craft', 'Graphics & Icons');
        $this->cat('Pendants & Symbols', 'Laser Cut Files');
        $charms = $this->item(250, 'Laser Cut Charms Set', $craft);
        $this->migrate('https://example.com');
        $this->assertSame($craft->id, $charms->refresh()->category_id);
    }
}
