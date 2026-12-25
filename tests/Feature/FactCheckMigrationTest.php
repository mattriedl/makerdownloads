<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FactCheckMigrationTest extends TestCase
{
    use RefreshDatabase;

    private string $lib;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        $this->lib = sys_get_temp_dir().'/dd-factcheck-'.uniqid();
        foreach (['a.stl', 'b.stl', 'c.stl', 'preview.jpg'] as $f) {
            File::ensureDirectoryExists("{$this->lib}/Gen");
            file_put_contents("{$this->lib}/Gen/{$f}", 'x');
        }
        config(['downloads.library_root' => $this->lib]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->lib);
        parent::tearDown();
    }

    private function cat(string $name, ?string $parent = null): Category
    {
        $p = $parent ? Category::firstOrCreate(['name' => $parent, 'parent_id' => null], ['is_active' => true]) : null;

        return Category::firstOrCreate(['name' => $name, 'parent_id' => $p?->id], ['is_active' => true]);
    }

    private function item(Category $cat, string $title, string $short, string $desc, string $seo, string $fileType): Item
    {
        return Item::create([
            'category_id' => $cat->id, 'title' => $title, 'short_description' => $short, 'description' => $desc,
            'file_type' => $fileType, 'file_size' => '1 MB', 'status' => 'published', 'published_at' => now()->subDay(),
            'seo_title' => $seo, 'seo_description' => str_repeat('x', 155),
        ]);
    }

    private function migrate(string $url = 'https://makerdownloads.com'): void
    {
        config(['app.url' => $url]);
        (require database_path('migrations/2026_12_25_000100_fact_check_item_text.php'))->up();
    }

    public function test_it_corrects_moved_graphics_jewelry_counts_and_titles(): void
    {
        $laser = $this->item($this->cat('Laser Cut & Craft', 'Graphics & Icons'), 'Family Tree 01',
            'Family Tree 01: print-ready design files (SVG, DXF, CDR) for t-shirts, mugs, stickers and other print projects.',
            "<p><strong>Family Tree 01</strong> is a print-ready design pack from our Family &amp; Occasions collection. It contains 30 files in SVG, DXF, CDR format for t-shirts, mugs, stickers, signs and other print projects.</p><h2>What's included</h2><ul><li>Formats: SVG, DXF, CDR</li><li>Files: 30</li><li>Download size: 5.5 MB</li></ul><h2>How to use it</h2><p>Vector files (SVG, EPS, AI) scale to any size.</p><p>Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.</p>",
            'Family Tree 01 – T-Shirt Design Files', 'SVG, DXF, CDR');
        $ring = $this->item($this->cat('Jewelry', 'CNC Models'), 'Swirl Filigree Band Rings',
            'Swirl Filigree Band Rings: free 3D relief model (STL) for CNC routers, ready for Aspire, Carveco, ArtCAM and other CAM software.',
            "<p><strong>Swirl Filigree Band Rings</strong> is a 3D relief model from our Jewelry collection, made for carving on a CNC router or milling machine. It comes as STL with a JPG preview render.</p><h2>What's included</h2><ul><li>Formats: STL</li><li>Files: 1</li><li>Download size: 56.2 MB</li></ul><h2>How to use it</h2><p>Import the STL into your CAM software.</p><p>Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.</p>",
            'Swirl Filigree Band Rings – Free CNC STL Model', 'STL');
        $gen = $this->item($this->cat('Terrain & Scenery', 'Tabletop Miniatures'), 'Cemetary Gate',
            'Cemetary Gate: 3D-printable tabletop miniature files (STL) from our Fantasy Heroes & NPCs collection, ready for your slicer.',
            "<p><strong>Cemetary Gate</strong> is a 3D-printable tabletop miniature pack from our Fantasy Heroes &amp; NPCs collection. It contains 4 files in STL format, ready to load into your slicer.</p><h2>What's included</h2><ul><li>Formats: STL</li><li>Files: 4</li><li>Download size: 2.6 MB</li></ul><h2>How to use it</h2><p>Print it.</p><p>Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.</p>",
            'Cemetary Gate – Free STL Miniature', 'STL');
        DB::table('items')->where('id', $gen->id)->update(['slug' => 'cemetary-gate']);
        $gen->links()->create(['label' => 'All files', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Gen', 'sort_order' => 0, 'is_active' => true]);

        $this->migrate();

        $laser->refresh();
        $this->assertStringContainsString('is a graphics pack from our Laser Cut &amp; Craft collection. It contains 30 files in SVG, DXF, CDR format.', $laser->description);
        $this->assertStringNotContainsString('t-shirts', $laser->description.$laser->short_description);
        $this->assertStringNotContainsString('Pick a single format', $laser->description);
        $this->assertSame('Family Tree 01 – Free Graphics', $laser->seo_title);
        $this->assertGreaterThanOrEqual(150, mb_strlen($laser->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($laser->seo_description));

        $ring->refresh();
        $this->assertStringContainsString('is a 3D jewelry model from our Jewelry collection', $ring->description);
        $this->assertStringNotContainsString('CNC router or milling', $ring->description);
        $this->assertSame('Swirl Filigree Band Rings – Free STL Jewelry Model', $ring->seo_title);
        $this->assertStringContainsString('3D jewelry model (STL)', $ring->short_description);

        $gen->refresh();
        $this->assertSame('Cemetery Gate', $gen->title);
        $this->assertSame('cemetary-gate', $gen->slug);                       // address unchanged
        $this->assertStringStartsWith('Cemetery Gate: ', $gen->short_description);
        $this->assertStringContainsString('from our Terrain & Scenery collection', $gen->short_description);
        $this->assertStringContainsString('<strong>Cemetery Gate</strong>', $gen->description);
        $this->assertStringContainsString('from our Terrain &amp; Scenery collection. It contains 3 files in STL format', $gen->description);
        $this->assertStringContainsString('<li>Files: 3</li>', $gen->description);
        $this->assertSame('Cemetery Gate – Free STL Miniature', $gen->seo_title);

        // A second run changes nothing more.
        $before = Item::orderBy('id')->get(['title', 'short_description', 'description', 'seo_title', 'seo_description'])->toArray();
        $this->migrate();
        $this->assertSame($before, Item::orderBy('id')->get(['title', 'short_description', 'description', 'seo_title', 'seo_description'])->toArray());
    }

    public function test_other_sites_are_left_alone(): void
    {
        $item = $this->item($this->cat('Jewelry', 'CNC Models'), 'Ring', 'Ring: free 3D relief model (STL) for CNC routers.',
            "<p><strong>Ring</strong> is a 3D relief model from our Jewelry collection.</p><h2>What's included</h2><ul><li>Formats: STL</li></ul>",
            'Ring – Free CNC STL Model', 'STL');

        $this->migrate('https://example.com');

        $this->assertSame('Ring – Free CNC STL Model', $item->fresh()->seo_title);
    }

    public function test_cut_off_meta_descriptions_are_rewritten_in_whole_sentences(): void
    {
        $mini = $this->cat('Terrain & Scenery', 'Tabletop Miniatures');
        $cut = 'Download Alien Field Generator, a 3D-printable tabletop miniature in STL format. Free files for resin and FDM printers, ready for your slicer. Free to.';
        $item = $this->item($mini, 'Alien Field Generator', 'x', '<p>x</p>', 'Alien Field Generator – Free STL Miniature', 'STL');
        DB::table('items')->where('id', $item->id)->update(['seo_description' => $cut]);
        $own = $this->item($mini, 'Bell Tower', 'x', '<p>x</p>', 'Bell Tower', 'RAR');
        DB::table('items')->where('id', $own->id)->update(['seo_description' => 'An admin wrote this one.']);

        config(['app.url' => 'https://makerdownloads.com']);
        (require database_path('migrations/2026_12_25_000200_tidy_item_seo_descriptions.php'))->up();

        $new = $item->fresh()->seo_description;
        $this->assertStringEndsWith('ready for your slicer.', preg_replace('/ (Free to download|Updated regularly|Download now)[^.]*\./', '', $new));
        $this->assertStringNotContainsString('Free to.', $new);
        $this->assertLessThanOrEqual(160, mb_strlen($new));
        $this->assertSame('An admin wrote this one.', $own->fresh()->seo_description);
    }

    public function test_seo_text_keeps_whole_sentences(): void
    {
        $t = \App\Support\SeoText::fit('Download Corvus Games Post Apocalyptic Fence Barriers, a 3D-printable tabletop miniature in STL format. Free files for resin and FDM printers, ready for your slicer.', 'MakerDownloads.com');
        $this->assertStringStartsWith('Download Corvus Games Post Apocalyptic Fence Barriers, a 3D-printable tabletop miniature in STL format. Free to download', $t);
        $this->assertStringNotContainsString('ready for your.', $t);
        $this->assertLessThanOrEqual(160, mb_strlen($t));
        $short = \App\Support\SeoText::fit('Download Dice Tower, a 3D-printable tabletop miniature in STL format. Free files for resin and FDM printers, ready for your slicer.', 'MakerDownloads.com');
        $this->assertGreaterThanOrEqual(140, mb_strlen($short));   // whole sentences beat filler words
        $this->assertLessThanOrEqual(160, mb_strlen($short));
    }
}
