<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ListEveryFormatMigrationTest extends TestCase
{
    use RefreshDatabase;

    private string $lib;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        $this->lib = sys_get_temp_dir().'/dd-formats-'.uniqid();
        // The charms pack: 4 SVG and one each of AI, DWG, DXF, EPS, PDF; listed as SVG, EPS, AI, PDF.
        foreach (['a.svg', 'b.svg', 'c.svg', 'd.svg', 'e.ai', 'f.dwg', 'g.dxf', 'h.eps', 'i.pdf', 'preview.jpg'] as $f) {
            File::ensureDirectoryExists("{$this->lib}/Charms");
            file_put_contents("{$this->lib}/Charms/{$f}", 'x');
        }
        foreach (['a.stl', 'b.stl', 'c.3mf', 'notes.pdf', 'shot.png'] as $f) {
            File::ensureDirectoryExists("{$this->lib}/Mechs");
            file_put_contents("{$this->lib}/Mechs/{$f}", 'x');
        }
        config(['downloads.library_root' => $this->lib]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->lib);
        parent::tearDown();
    }

    private function cat(string $name, string $parent): Category
    {
        $p = Category::firstOrCreate(['name' => $parent, 'parent_id' => null], ['is_active' => true]);

        return Category::firstOrCreate(['name' => $name, 'parent_id' => $p->id], ['is_active' => true]);
    }

    private function migrate(string $url = 'https://makerdownloads.com'): array
    {
        config(['app.url' => $url]);
        $m = require database_path('migrations/2026_12_30_000100_list_every_item_format.php');
        $m->up();

        return $m->changed;
    }

    private function charms(): Item
    {
        $item = Item::create([
            'category_id' => $this->cat('Laser Cut & Craft', 'Graphics & Icons')->id, 'title' => 'Laser Cut Charms Set',
            'short_description' => 'Laser Cut Charms Set: SVG, EPS, AI, PDF graphics for design, craft and print projects.',
            'description' => '<p><strong>Laser Cut Charms Set</strong> is a graphics pack from our Laser Cut &amp; Craft collection. It contains 9 files in SVG, EPS, AI, PDF format.</p>'
                ."<h2>What's included</h2><ul><li>Formats: SVG, EPS, AI, PDF</li><li>Files: 9</li><li>Download size: 28.3 MB</li><li>Download options: All files, SVG files, EPS files, AI files, PDF files</li></ul>"
                .'<h2>How to use it</h2><p>Open the files.</p><p>Downloads come as a zip built for you on the spot. Pick a single format to keep the download small.</p>',
            'file_type' => 'SVG, EPS, AI, PDF', 'file_size' => '28.3 MB', 'status' => 'published', 'published_at' => now()->subDay(),
            'seo_title' => 'Laser Cut Charms Set – Free Graphics', 'seo_description' => str_repeat('x', 155),
        ]);
        foreach (['All files' => null, 'SVG files' => 'svg', 'EPS files' => 'eps', 'AI files' => 'ai', 'PDF files' => 'pdf'] as $label => $fmt) {
            $item->links()->create(['label' => $label, 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Charms', 'formats' => $fmt,
                'sort_order' => $item->links()->count(), 'is_active' => true]);
        }

        return $item;
    }

    public function test_missing_formats_are_listed_tagged_and_get_buttons(): void
    {
        $item = $this->charms();

        $changed = $this->migrate();

        $this->assertSame(['laser-cut-charms-set' => ['DXF', 'DWG']], $changed);
        $item->refresh();
        $this->assertSame('SVG, EPS, AI, PDF, DXF, DWG', $item->file_type);
        $this->assertStringContainsString('<li>Formats: SVG, EPS, AI, PDF, DXF, DWG</li>', $item->description);
        $this->assertStringContainsString('It contains 9 files in SVG, EPS, AI, PDF, DXF, DWG format.', $item->description);
        $this->assertStringContainsString('<li>Download options: All files, SVG files, EPS files, AI files, PDF files, DXF files, DWG files</li>', $item->description);
        $this->assertStringStartsWith('Laser Cut Charms Set: SVG, EPS, AI, PDF, DXF, DWG graphics', $item->short_description);
        $this->assertSame(['dxf', 'dwg'], $item->links()->orderBy('sort_order')->get()->slice(5)->pluck('formats')->values()->all());
        $this->assertSame(['ai', 'dwg', 'dxf', 'eps', 'pdf', 'svg'], $item->tags()->pluck('slug')->sort()->values()->all());

        // A second run changes nothing more.
        $this->assertSame([], $this->migrate());
        $this->assertSame(7, $item->links()->count());
    }

    public function test_miniatures_get_model_formats_only_and_hand_edited_text_is_kept(): void
    {
        $mechs = Item::create([
            'category_id' => $this->cat('Vehicles & Mechs', 'Tabletop Miniatures')->id, 'title' => 'Mechs',
            'short_description' => 'Mechs: 3D-printable tabletop miniature files (STL) from our Vehicles & Mechs collection, ready for your slicer.',
            'description' => "<p><strong>Mechs</strong> is a pack. It contains 3 files in STL format, ready to load into your slicer.</p><h2>What's included</h2><ul><li>Formats: STL</li></ul>",
            'file_type' => 'STL', 'file_size' => '1 MB', 'status' => 'published', 'published_at' => now()->subDay(),
            'seo_title' => 'Mechs', 'seo_description' => str_repeat('x', 155),
        ]);
        $mechs->links()->create(['label' => 'Download', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Mechs', 'sort_order' => 0, 'is_active' => true]);
        $edited = $this->charms();
        $edited->update(['description' => '<p>The admin rewrote this.</p>']);

        $changed = $this->migrate();

        $this->assertSame(['mechs' => ['3MF']], $changed);                    // no PDF or PNG for a miniature
        $mechs->refresh();
        $this->assertSame('STL, 3MF', $mechs->file_type);
        $this->assertStringContainsString('(STL, 3MF)', $mechs->short_description);
        $this->assertSame(1, $mechs->links()->count());                       // single download stays single
        $this->assertSame('SVG, EPS, AI, PDF', $edited->fresh()->file_type);
    }

    public function test_other_sites_are_left_alone(): void
    {
        $item = $this->charms();

        $this->migrate('https://example.com');

        $this->assertSame('SVG, EPS, AI, PDF', $item->fresh()->file_type);
    }
}
