<?php

namespace Tests\Feature;

use App\Models\Item;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryImportCutFilesTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        Storage::fake('public');
        $this->root = sys_get_temp_dir().'/dd-cutfiles-'.uniqid();
        $lib = "{$this->root}/lib";
        foreach (['CC0Laser/01/001_owl/owl_layers.svg', 'CC0Laser/01/001_owl/owl_layers.dxf', 'CC0Laser/01/001_owl/owl_preview.png',
            'CC0Laser/boxes/001_box/box.svg', 'IconPacks/weather/svg/sun.svg', 'IconPacks/weather/png/sun.png', 'IconPacks/smileys/png/grin.png'] as $f) {
            File::ensureDirectoryExists(dirname("{$lib}/{$f}"));
            file_put_contents("{$lib}/{$f}", 'x');
        }
        config(['downloads.library_root' => $lib]);
        $head = ['id', 'status', 'category', 'subcategory', 'title', 'path', 'files', 'formats', 'format_counts', 'thumb_key', 'variant_label', 'kind', 'details', 'credit'];
        $rows = [
            ['910001', 'ready', 'Laser Cut Files', 'Layered Animals', 'Cartoon Owl Layered Cut File', 'CC0Laser/01/001_owl', '3', 'svg dxf', 'svg:1 dxf:1 png:1', '', '',
                'laser', '5 layers | Size: 202 x 198 mm', 'Original artwork by lemmling on Openclipart, released as CC0 (public domain): https://openclipart.org/detail/17566'],
            ['910002', 'ready', 'Laser Cut Files', 'Boxes', 'Simple Open Box', 'CC0Laser/boxes/001_box', '1', 'svg', 'svg:1', '', '',
                'box', 'Material thickness: 3 mm', ''],
            ['930001', 'ready', 'Graphics & Icons', 'Line Icons', 'Weather Line Icons', 'IconPacks/weather', '2', 'svg png', 'svg:1 png:1', '', '',
                'icons', '100 icons | Style: line, 24 px grid', 'Icons from Tabler Icons by Paweł Kuna (https://tabler.io/icons), MIT licence.'],
            ['930002', 'ready', 'Graphics & Icons', '3D Emoji', 'Smileys & Faces 3D Emoji', 'IconPacks/smileys', '1', 'png', 'png:1', '', '',
                'emoji', '100 emoji', 'Emoji from Microsoft Fluent Emoji, MIT licence.'],
        ];
        $fh = fopen("{$this->root}/items.csv", 'w');
        fputcsv($fh, $head, escape: '\\');
        foreach ($rows as $r) {
            fputcsv($fh, $r, escape: '\\');
        }
        fclose($fh);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_cut_files_and_boxes_get_their_own_descriptions_details_and_credit(): void
    {
        $this->artisan('library:import', ['--csv' => "{$this->root}/items.csv", '--packs' => "{$this->root}/items.csv",
            '--imported' => "{$this->root}/imported.txt", '--thumbs' => "{$this->root}/none", '--with-no-image' => true])->assertSuccessful();

        $owl = Item::where('title', 'Cartoon Owl Layered Cut File')->firstOrFail();
        $this->assertSame('Laser Cut Files', $owl->category->parent->name);
        $this->assertStringContainsString('Cricut', $owl->description);
        $this->assertStringContainsString('<li>5 layers</li>', $owl->description);
        $this->assertStringContainsString('Credits and licence', $owl->description);
        $this->assertStringContainsString('lemmling', $owl->description);
        $this->assertStringEndsWith('– Free SVG Cut File', $owl->seo_title);
        $this->assertGreaterThanOrEqual(150, mb_strlen($owl->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($owl->seo_description));

        $box = Item::where('title', 'Simple Open Box')->firstOrFail();
        $this->assertStringContainsString('finger joints', $box->short_description ?? $box->description);
        $this->assertStringContainsString('Material thickness: 3 mm', $box->description);
        $this->assertStringNotContainsString('Credits and licence', $box->description);
        $this->assertStringEndsWith('– Free Laser Cut Box', $box->seo_title);

        $icons = Item::where('title', 'Weather Line Icons')->firstOrFail();
        $this->assertSame('Graphics & Icons', $icons->category->parent->name);
        $this->assertStringContainsString('currentColor', $icons->description);
        $this->assertStringContainsString('<li>100 icons</li>', $icons->description);
        $this->assertStringEndsWith('– Free SVG Icon Pack', $icons->seo_title);
        $this->assertGreaterThanOrEqual(150, mb_strlen($icons->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($icons->seo_description));

        $emoji = Item::where('title', 'Smileys & Faces 3D Emoji')->firstOrFail();
        $this->assertStringContainsString('stickers', $emoji->description);
        $this->assertStringEndsWith('– Free Emoji Pack', $emoji->seo_title);
    }
}
