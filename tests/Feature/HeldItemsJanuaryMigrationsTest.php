<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HeldItemsJanuaryMigrationsTest extends TestCase
{
    use RefreshDatabase;

    private string $lib;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        Storage::fake('public');
        $this->lib = sys_get_temp_dir().'/held-items-lib-'.Str::random(8);
        File::ensureDirectoryExists($this->lib);
        config(['downloads.library_root' => $this->lib, 'app.url' => 'https://makerdownloads.com']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->lib);
        parent::tearDown();
    }

    private function cat(string $name, string $parent): Category
    {
        $p = Category::firstOrCreate(['slug' => Str::slug($parent)], ['name' => $parent, 'is_active' => true]);

        return Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'parent_id' => $p->id, 'is_active' => true]);
    }

    private function item(int $id, string $title, Category $cat, string $status): Item
    {
        $item = new Item(['category_id' => $cat->id, 'title' => $title, 'slug' => Str::slug($title), 'status' => $status,
            'published_at' => now()->subDay(), 'short_description' => 'x', 'description' => '<p>x</p>']);
        $item->id = $id;
        $item->save();

        return $item;
    }

    private function migrateFile(string $file): object
    {
        $m = require database_path("migrations/{$file}");
        $m->up();

        return $m;
    }

    public function test_didactical_games_is_hidden_with_a_redirect_to_its_category(): void
    {
        $cat = $this->cat('Toys, Games & Models', 'Laser Cut Files');
        $item = $this->item(263, 'Didactical Games', $cat, 'published');

        $this->migrateFile('2027_01_02_000100_hide_didactical_games.php');

        $this->assertSame('draft', $item->fresh()->status);
        $this->assertSame('/category/toys-games-models', DB::table('redirects')->where('from_path', '/download/didactical-games')->value('to_url'));
    }

    public function test_universal_box_gets_its_own_drawings_and_is_published(): void
    {
        $cat = $this->cat('Laser Cut Boxes', 'Laser Cut Files');
        $item = $this->item(2873, 'Universal Box with Lid', $cat, 'draft');
        File::ensureDirectoryExists($this->lib.'/CC0Laser/boxes/026_box');
        file_put_contents($this->lib.'/CC0Laser/boxes/026_box/old.svg', '<svg/>');
        $item->links()->create(['label' => 'All files', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'CC0Laser/boxes/026_box']);

        $this->migrateFile('2027_01_02_000300_universal_box_with_lid_drawings.php');

        $item = $item->fresh();
        $this->assertSame('published', $item->status);
        $this->assertFileExists($this->lib.'/CC0Laser/boxes/026_box/old.svg');  // old folder untouched
        $links = $item->links()->orderBy('sort_order')->get();
        $this->assertSame(['All files', 'SVG files', 'DXF files', 'PDF files', 'EPS files'], $links->pluck('label')->all());
        $this->assertCount(5, $links->first()->folderFiles());                    // 4 drawings + preview
        $this->assertCount(1, $links[1]->folderFiles());
        $this->assertStringContainsString('Lid: sits on top of the box', $item->description);
        $this->assertStringContainsString('UniversalBox', $item->description);
        $this->assertTrue(Storage::disk('public')->exists($item->thumbnail));
        $this->assertSame(1, $item->screenshots()->count());
        $len = mb_strlen($item->seo_description);
        $this->assertTrue($len >= 150 && $len <= 160, "seo_description is {$len} chars");
        $this->assertLessThanOrEqual(70, mb_strlen($item->seo_title));
    }

    public function test_universal_box_stays_a_draft_when_the_library_is_missing(): void
    {
        $cat = $this->cat('Laser Cut Boxes', 'Laser Cut Files');
        $item = $this->item(2873, 'Universal Box with Lid', $cat, 'draft');
        config(['downloads.library_root' => $this->lib.'/missing']);

        $this->migrateFile('2027_01_02_000300_universal_box_with_lid_drawings.php');

        $this->assertSame('draft', $item->fresh()->status);
    }

    private function chaosWarrior(): Item
    {
        $cat = $this->cat('Fantasy Heroes & NPCs', 'Tabletop Miniatures');
        $item = $this->item(150, 'Chaos Warrior', $cat, 'draft');
        DB::table('redirects')->insert(['from_path' => '/download/chaos-warrior', 'to_url' => '/category/'.$cat->slug,
            'status_code' => 302, 'created_at' => now(), 'updated_at' => now()]);
        $dir = $this->lib.'/minis/chaos-warrior';
        File::ensureDirectoryExists($dir);
        // The wrong photo, also used as the current thumbnail.
        $img = imagecreatetruecolor(300, 200);
        for ($x = 0; $x < 300; $x++) {
            imageline($img, $x, 0, $x, 199, imagecolorallocate($img, $x % 256, 80, 200 - ($x % 200)));
        }
        ob_start();
        imagejpeg($img, null, 90);
        $jpg = ob_get_clean();
        file_put_contents("{$dir}/town_ruins.jpg", $jpg);
        Storage::disk('public')->put('items/library/chaos-warrior-old.webp', $jpg);
        $item->forceFill(['thumbnail' => 'items/library/chaos-warrior-old.webp'])->saveQuietly();
        file_put_contents("{$dir}/warrior.stl", $this->stl());
        $item->links()->create(['label' => 'Download', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'minis/chaos-warrior']);

        return $item;
    }

    /** A small ASCII STL: a tetrahedron. */
    private function stl(): string
    {
        $p = [[0, 0, 0], [20, 0, 0], [10, 17, 0], [10, 6, 25]];
        $out = "solid w\n";
        foreach ([[0, 2, 1], [0, 1, 3], [1, 2, 3], [2, 0, 3]] as $f) {
            $out .= "facet normal 0 0 0\nouter loop\n";
            foreach ($f as $i) {
                $out .= 'vertex '.implode(' ', $p[$i])."\n";
            }
            $out .= "endloop\nendfacet\n";
        }

        return $out."endsolid w\n";
    }

    public function test_chaos_warrior_gets_rendered_pictures_and_is_published(): void
    {
        if (! Process::run(['python3', '-c', 'import stl, numpy, PIL'])->successful()) {
            $this->markTestSkipped('python3 with numpy-stl is not installed here');
        }
        $item = $this->chaosWarrior();

        $m = $this->migrateFile('2027_01_02_000200_chaos_warrior_model_pictures.php');

        $item = $item->fresh();
        $this->assertSame('published', $item->status, json_encode($m->log));
        $this->assertNotSame('items/library/chaos-warrior-old.webp', $item->thumbnail);
        $this->assertTrue(Storage::disk('public')->exists($item->thumbnail));
        $this->assertSame(1, $item->screenshots()->count());
        $this->assertSame(['town_ruins.jpg'], $m->log['excluded_from_download']);
        $this->assertSame(['warrior.stl'], array_values($item->links()->first()->folderFiles()));
        $this->assertNull(DB::table('redirects')->where('from_path', '/download/chaos-warrior')->first());
    }

    public function test_chaos_warrior_stays_hidden_when_nothing_renders(): void
    {
        $item = $this->chaosWarrior();
        unlink($this->lib.'/minis/chaos-warrior/warrior.stl');

        $this->migrateFile('2027_01_02_000200_chaos_warrior_model_pictures.php');

        $item = $item->fresh();
        $this->assertSame('draft', $item->status);
        $this->assertSame('items/library/chaos-warrior-old.webp', $item->thumbnail);
        $this->assertNotNull(DB::table('redirects')->where('from_path', '/download/chaos-warrior')->first());
    }

    public function test_retry_hosts_the_box_files_when_the_library_cannot_be_written(): void
    {
        Storage::fake('local');
        $cat = $this->cat('Laser Cut Boxes', 'Laser Cut Files');
        $item = $this->item(2873, 'Universal Box with Lid', $cat, 'draft');
        $item->links()->create(['label' => 'All files', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'CC0Laser/boxes/026_box']);
        config(['downloads.library_root' => $this->lib.'/missing']);

        $m = $this->migrateFile('2027_01_02_000400_retry_held_items.php');

        $item = $item->fresh();
        $this->assertSame('published', $item->status, json_encode($m->log));
        $links = $item->links()->orderBy('sort_order')->get();
        $this->assertSame(['All files', 'SVG files', 'DXF files', 'PDF files', 'EPS files'], $links->pluck('label')->all());
        $this->assertSame([ItemLink::TYPE_HOSTED], $links->pluck('type')->unique()->values()->all());
        foreach ($links as $link) {
            $this->assertTrue(Storage::disk('local')->exists($link->file_path));
            $this->assertTrue($link->fresh()->isSafeToServe());
        }
        $this->assertStringEndsWith('.zip', $links->first()->file_path);
        $this->assertStringContainsString('downloads as one .zip file', $item->description);
    }

    public function test_retry_renders_chaos_warrior_in_php_when_python_fails(): void
    {
        $item = $this->chaosWarrior();
        Process::fake(['*' => Process::result(errorOutput: 'No module named stl', exitCode: 1)]);

        $m = $this->migrateFile('2027_01_02_000400_retry_held_items.php');

        $item = $item->fresh();
        $this->assertSame('published', $item->status, json_encode($m->log));
        $this->assertStringContainsString('php render', $m->log['chaosWarrior']);
        $this->assertTrue(Storage::disk('public')->exists($item->thumbnail));
        $this->assertNotSame('items/library/chaos-warrior-old.webp', $item->thumbnail);
        $this->assertSame(['warrior.stl'], array_values($item->links()->first()->folderFiles()));
        $this->assertNull(DB::table('redirects')->where('from_path', '/download/chaos-warrior')->first());
    }

    public function test_retry_leaves_published_items_alone(): void
    {
        $cat = $this->cat('Laser Cut Boxes', 'Laser Cut Files');
        $item = $this->item(2873, 'Universal Box with Lid', $cat, 'published');

        $m = $this->migrateFile('2027_01_02_000400_retry_held_items.php');

        $this->assertSame('not a draft, left alone', $m->log['universalBox']);
        $this->assertSame(0, $item->links()->count());
    }

    public function test_finish_unpacks_chaos_warrior_models_from_its_archive(): void
    {
        if (! Process::run(['7z', 'i'])->successful()) {
            $this->markTestSkipped('7-Zip is not installed here');
        }
        $item = $this->chaosWarrior();
        $dir = $this->lib.'/minis/chaos-warrior';
        rename("{$dir}/warrior.stl", sys_get_temp_dir().'/warrior.stl');
        Process::path(sys_get_temp_dir())->run(['7z', 'a', '-y', "{$dir}/chaos.7z", 'warrior.stl']);
        @unlink(sys_get_temp_dir().'/warrior.stl');
        $item->forceFill(['description' => '<ul><li>Files: 2</li></ul><p>Downloads come as a zip built for you on the spot. Inside the zip, open the RAR archive.</p>'])->saveQuietly();

        $m = $this->migrateFile('2027_01_02_000500_finish_held_items.php');

        $item = $item->fresh();
        $this->assertSame('published', $item->status, json_encode($m->log));
        $this->assertSame(['chaos.7z'], array_values($item->links()->first()->folderFiles()));
        $this->assertStringContainsString('<li>Files: 1</li>', $item->description);
        $this->assertStringContainsString('The download is the RAR archive itself', $item->description);
        $this->assertSame(1, $item->screenshots()->count());
        $this->assertFalse(is_dir(storage_path('app/private/render-chaos-warrior')));
    }

    public function test_finish_gives_the_hosted_box_files_their_formats_and_the_zip_size(): void
    {
        Storage::fake('local');
        $cat = $this->cat('Laser Cut Boxes', 'Laser Cut Files');
        $item = $this->item(2873, 'Universal Box with Lid', $cat, 'draft');
        config(['downloads.library_root' => $this->lib.'/missing']);
        $this->migrateFile('2027_01_02_000400_retry_held_items.php');

        $this->migrateFile('2027_01_02_000500_finish_held_items.php');

        $item = $item->fresh();
        $links = $item->links()->orderBy('sort_order')->get();
        $this->assertSame([null, 'svg', 'dxf', 'pdf', 'eps'], $links->pluck('formats')->all());
        $this->assertSame($links->first()->file_size, $item->file_size);
        $this->assertStringContainsString('<li>Download size: '.$links->first()->file_size.'</li>', $item->description);
    }

    public function test_a_folder_option_with_one_file_is_described_as_that_file(): void
    {
        $cat = $this->cat('Fantasy Heroes & NPCs', 'Tabletop Miniatures');
        $item = $this->item(151, 'One File Pack', $cat, 'published');
        File::ensureDirectoryExists($this->lib.'/one');
        file_put_contents($this->lib.'/one/pack.rar', str_repeat('x', 2048));
        $link = $item->links()->create(['label' => 'Download', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'one']);

        $c = \App\Support\LinkContents::for($link);

        $this->assertSame('file', $c['delivery']);
        $this->assertSame('.rar', $c['delivered_as']);
    }
}
