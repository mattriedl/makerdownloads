<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryImportTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        Storage::fake('public');

        $this->root = sys_get_temp_dir().'/dd-libimport-'.uniqid();
        $lib = "{$this->root}/lib";
        foreach ([
            'TableTopMinis/MINI (1)/Goblins/goblin.stl' => 'solid goblin',
            'TableTopMinis/MINI (1)/Goblins/goblin.obj' => 'o goblin',
            'TableTopMinis/MINI (1)/Goblins/Warboss/boss.stl' => 'solid boss',
            'TableTopMinis/MINI (2)/Orc/supported/orc.stl' => 'solid orc s',
            'TableTopMinis/MINI (2)/Orc/unsupported/orc.stl' => 'solid orc',
            'TshirtDesigns/Xmas/tree.svg' => '<svg/>',
            'Thumbs/k1/thumb.webp' => 'webp',
            'Thumbs/k1/shot1.webp' => 'webp1',
        ] as $path => $content) {
            $dir = in_array(explode('/', $path)[0], ['Thumbs'], true) ? $this->root : $lib;
            File::ensureDirectoryExists(dirname("{$dir}/{$path}"));
            file_put_contents("{$dir}/{$path}", $content);
        }
        config(['downloads.library_root' => $lib]);

        $head = ['id', 'status', 'key', 'variant', 'category', 'subcategory', 'title', 'title_from', 'original', 'path',
            'files', 'size_mb', 'formats', 'format_counts', 'thumb_key', 'screenshots', 'group', 'group_id', 'role', 'variant_label'];
        $rows = [
            ['1', 'ready', 'goblins', '', 'Tabletop Miniatures', 'Monsters & Creatures', 'Goblins', 'name', 'Goblins',
                'TableTopMinis/MINI (1)/Goblins', '2', '0.1', 'stl obj', 'stl:1 obj:1', 'k1', '1', 'MINI (1)', '1', 'single', ''],
            ['2', 'ready', 'orc', 'Supported', 'Tabletop Miniatures', 'Fantasy Heroes & NPCs', 'Orc', 'parent', 'supported',
                'TableTopMinis/MINI (2)/Orc/supported', '1', '0.1', 'stl', 'stl:1', '', '0', 'MINI (2)', '2', 'variant', 'Supported'],
            ['3', 'variant of 2', 'orc', 'Unsupported', 'Tabletop Miniatures', 'Fantasy Heroes & NPCs', 'Orc', 'parent', 'unsupported',
                'TableTopMinis/MINI (2)/Orc/unsupported', '1', '0.1', 'stl', 'stl:1', '', '0', 'MINI (2)', '2', 'variant', 'Unsupported'],
            ['5', 'HOLD (trademark: x)', 'warboss', '', 'Tabletop Miniatures', 'Monsters & Creatures', 'Warboss', 'name', 'Warboss',
                'TableTopMinis/MINI (1)/Goblins/Warboss', '1', '0.1', 'stl', 'stl:1', '', '0', 'MINI (1)', '5', 'single', ''],
            ['4', 'HOLD (trademark: x)', 'xmas', '', 'T-Shirt Designs', 'Holidays', 'Xmas', 'name', 'Xmas',
                'TshirtDesigns/Xmas', '1', '0.1', 'svg', 'svg:1', '', '0', 'Xmas', '4', 'single', ''],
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

    private function import(array $options = []): \Illuminate\Testing\PendingCommand
    {
        return $this->artisan('library:import', ['--csv' => "{$this->root}/items.csv", '--packs' => "{$this->root}/items.csv", '--imported' => "{$this->root}/imported.txt", '--thumbs' => "{$this->root}/Thumbs"] + $options);
    }

    public function test_it_creates_draft_items_with_categories_images_and_format_buttons(): void
    {
        $this->import()->assertSuccessful();

        $this->assertSame(2, Item::count(), 'held packs and other versions are not separate items');

        $goblins = Item::where('title', 'Goblins')->firstOrFail();
        $this->assertSame(Item::STATUS_DRAFT, $goblins->status);
        $this->assertSame('Monsters & Creatures', $goblins->category->name);
        $this->assertSame('Tabletop Miniatures', $goblins->category->parent->name);
        $this->assertSame(['All files', 'STL files', 'OBJ files'], $goblins->links()->orderBy('sort_order')->pluck('label')->all());
        $this->assertSame([null, 'stl', 'obj'], $goblins->links()->orderBy('sort_order')->pluck('formats')->all());
        $this->assertNotNull($goblins->thumbnail);
        Storage::disk('public')->assertExists($goblins->thumbnail);
        $this->assertSame(1, $goblins->screenshots()->count());
        $this->assertEqualsCanonicalizing(['STL', 'OBJ'], $goblins->tags()->pluck('name')->all());
        $this->assertLessThanOrEqual(70, mb_strlen($goblins->seo_title));
        $this->assertGreaterThanOrEqual(150, mb_strlen($goblins->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($goblins->seo_description));
        $this->assertDoesNotMatchRegularExpression('/\b(19|20)\d{2}\b/', $goblins->seo_title.$goblins->seo_description);

        // A nested pack (held here) is not part of its parent's download.
        $this->assertSame(['goblin.obj', 'goblin.stl'], array_values($goblins->links()->orderBy('sort_order')->first()->folderFiles()));

        $orc = Item::where('title', 'Orc')->firstOrFail();
        $this->assertSame(['Supported', 'Unsupported'], $orc->links()->orderBy('sort_order')->pluck('label')->all());
        $this->assertSame(['orc.stl'], array_values($orc->links()->orderBy('sort_order')->first()->folderFiles()));
    }

    public function test_running_again_skips_packs_already_imported_and_dry_run_saves_nothing(): void
    {
        $this->import(['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Item::count());
        $this->assertSame(0, Category::count());

        $this->import()->assertSuccessful();
        $this->import()->expectsOutputToContain('2 already imported')->assertSuccessful();

        // New images for an imported pack replace the old ones.
        file_put_contents("{$this->root}/Thumbs/k1/thumb.webp", 'new-webp');
        $this->import(['--refresh-images' => true])->expectsOutputToContain('images refreshed on 2')->assertSuccessful();
        $goblins = Item::where('title', 'Goblins')->firstOrFail();
        $this->assertSame('new-webp', Storage::disk('public')->get($goblins->thumbnail));
        $this->assertSame(1, $goblins->screenshots()->count());
        $this->assertSame(2, Item::count());
        $this->assertSame(5, ItemLink::count());

        // A pack whose link was moved elsewhere (or that was regrouped under a parent folder) is not
        // imported again: the record of published paths still covers it.
        // Corrections in the list reach imported items with --refresh-text (old address redirects).
        $csv = file_get_contents("{$this->root}/items.csv");
        file_put_contents("{$this->root}/items.csv", str_replace(',Goblins,name,', ',"Goblin Raiders",name,', $csv));
        $this->import(['--refresh-text' => true])->assertSuccessful();
        $raiders = Item::where('title', 'Goblin Raiders')->firstOrFail();
        $this->assertStringContainsString('Goblin Raiders', $raiders->description.$raiders->seo_title);
        $this->assertSame('goblin-raiders', $raiders->slug);
        file_put_contents("{$this->root}/items.csv", $csv);
        $this->import(['--refresh-text' => true])->assertSuccessful();

        $this->assertStringContainsString('TableTopMinis/MINI (1)/Goblins', file_get_contents("{$this->root}/imported.txt"));
        ItemLink::where('file_path', 'TableTopMinis/MINI (1)/Goblins')->update(['file_path' => '__unpacked/goblins']);
        $this->import()->expectsOutputToContain('Created 0 draft(s)')->assertSuccessful();
        $this->assertSame(2, Item::count());
    }

    public function test_items_can_be_scheduled_a_few_per_day_and_go_live_on_their_own(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2027-03-01 05:00', 'America/Los_Angeles'));
        $this->import(['--schedule-per-day' => 2, '--schedule-hours' => '9-17'])->assertSuccessful();

        $items = Item::orderBy('published_at')->get();
        $this->assertCount(2, $items);
        $this->assertSame([Item::STATUS_SCHEDULED, Item::STATUS_SCHEDULED], $items->pluck('status')->all());
        $times = $items->map(fn ($i) => $i->published_at->setTimezone('America/Los_Angeles')->format('Y-m-d H:i'))->all();
        $this->assertSame(['2027-03-01 09:00', '2027-03-01 13:00'], $times);
        $this->get('/download/goblins')->assertNotFound();

        // A later batch continues after the last slot (next day once the window is full).
        $this->travelTo(\Carbon\Carbon::parse('2027-03-01 09:30', 'America/Los_Angeles'));
        $this->artisan('content:release-scheduled')->assertSuccessful();
        $this->assertSame(1, Item::where('status', Item::STATUS_PUBLISHED)->count());
        $this->get('/download/'.$items->first()->slug)->assertOk();
    }
}
