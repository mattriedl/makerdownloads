<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemLink;
use App\Support\LinkContents;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadOptionsTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);

        $this->root = sys_get_temp_dir().'/dd-options-'.uniqid();
        mkdir("{$this->root}/Knight", 0777, true);
        mkdir("{$this->root}/Dragon", 0777, true);
        foreach (['a.stl', 'b.stl', 'c.obj', 'preview.jpg'] as $f) {
            file_put_contents("{$this->root}/Knight/{$f}", str_repeat('x', 100));
        }
        file_put_contents("{$this->root}/Dragon/Dragon.rar", "Rar!\x1a\x07\x00".str_repeat('x', 100));
        file_put_contents("{$this->root}/Dragon/photo.jpg", 'jpg');
        config(['downloads.library_root' => $this->root]);

        $this->item = Item::published()->firstOrFail();
        $this->item->links()->delete();
        foreach ([['All files', null], ['STL files', 'stl'], ['OBJ files', 'obj']] as $i => [$label, $formats]) {
            $this->item->links()->create(['label' => $label, 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Knight', 'formats' => $formats, 'sort_order' => $i, 'is_active' => true]);
        }
    }

    public function test_each_option_is_named_and_says_what_it_contains(): void
    {
        [$all, $stl, $obj] = $this->item->links()->get()->all();

        $this->assertSame('Complete pack', $all->optionName());
        $this->assertSame('STL files only', $stl->optionName());
        $lychee = new ItemLink(['label' => 'Lychee files', 'type' => ItemLink::TYPE_FOLDER, 'formats' => 'lys,lyt']);
        $this->assertSame('Lychee files only', $lychee->optionName());
        $this->assertSame('LYS + LYT files only', (new ItemLink(['label' => 'Extras', 'formats' => 'lys,lyt']))->optionName());

        $this->assertSame('3 STL, 1 OBJ', LinkContents::describe(['stl' => 3, 'obj' => 1]));
        $contents = LinkContents::for($all);
        $this->assertSame('zip', $contents['delivery']);
        $this->assertSame(4, $contents['files']);
        $this->assertSame('2 STL, 1 OBJ, 1 preview image', $contents['summary']);
        $this->assertSame('2 STL', LinkContents::for($stl)['summary']);
        $this->assertSame([], LinkContents::for($obj)['packed']);
    }

    public function test_download_options_come_after_the_images_and_details(): void
    {
        $html = $this->get(route('items.show', $this->item))->assertOk()->getContent();

        $details = strpos($html, 'id="details"');
        $download = strpos($html, 'id="download"');
        $this->assertNotFalse($download);
        $this->assertGreaterThan($details, $download, 'download options sit below the details');
        // No download link above the details any more.
        $this->assertStringNotContainsString(route('items.get', $this->item), substr($html, 0, $details));

        $section = substr($html, $download);
        foreach (['Complete pack', 'STL files only', 'OBJ files only', 'Download everything', 'Download STL only', '2 STL, 1 OBJ, 1 preview image', 'one <strong>.zip</strong> file'] as $text) {
            $this->assertStringContainsString($text, $section, $text);
        }
        $this->assertStringContainsString('3 download options further down this page', $html);
    }

    public function test_a_rar_pack_says_the_archive_is_inside_the_zip(): void
    {
        $this->item->links()->delete();
        $this->item->links()->create(['label' => 'Download', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Dragon', 'is_active' => true]);

        $this->get(route('items.show', $this->item))->assertOk()
            ->assertSee('Complete pack')
            ->assertSee('1 RAR, 1 preview image')
            ->assertSee('packed in a RAR archive', false)
            ->assertSee('7-Zip');
        $this->get(route('items.get', [$this->item, $this->item->links()->first()]))->assertOk()
            ->assertSee('arrives as one .zip file')
            ->assertSee('includes a RAR archive');
    }

    public function test_the_countdown_page_names_the_option_and_lists_the_others(): void
    {
        $stl = $this->item->links()->where('formats', 'stl')->firstOrFail();

        $this->get(route('items.get', [$this->item, $stl]))->assertOk()
            ->assertSee('STL files only')
            ->assertSee('2 STL')
            ->assertSee('Download .zip')
            ->assertSee('Other download options for this item')
            ->assertSee('Complete pack');
    }

    public function test_every_image_is_shown_in_the_gallery(): void
    {
        Storage::fake('public');
        foreach (range(1, 7) as $n) {
            $path = "screenshots/test-{$n}.png";
            $img = imagecreatetruecolor(400, 300);
            ob_start();
            imagepng($img);
            Storage::disk('public')->put($path, ob_get_clean());
            $this->item->screenshots()->create(['path' => $path, 'sort_order' => $n]);
        }

        $html = $this->get(route('items.show', $this->item))->assertOk()->getContent();
        $this->assertSame(7, substr_count($html, 'data-gallery-thumb='));
        $this->assertStringContainsString('/ 7', $html);
        $this->assertStringContainsString('resized/240/', $html, 'thumbnails are small copies, not the originals');
    }
}
