<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemLink;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_lists_folders_and_attach_replaces_images_with_captions(): void
    {
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);
        Storage::fake('public');
        $item = Item::published()->firstOrFail();
        $item->links()->delete();
        $item->links()->create(['label' => 'All files', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Minis/Knight', 'is_active' => true]);
        $item->links()->create(['label' => 'STL files', 'type' => ItemLink::TYPE_FOLDER, 'file_path' => 'Minis/Knight', 'formats' => 'stl', 'is_active' => true]);
        $item->screenshots()->create(['path' => 'screenshots/old.webp', 'sort_order' => 1]);
        Storage::disk('public')->put('screenshots/old.webp', 'old');

        $list = sys_get_temp_dir().'/gallery-'.uniqid().'.json';
        $this->artisan('library:gallery', ['--export' => true, '--list' => $list, '--slug' => [$item->slug]])->assertSuccessful();
        $this->assertSame(['Minis/Knight'], json_decode(file_get_contents($list), true)[0]['paths']);

        $dir = sys_get_temp_dir().'/gallery-out-'.uniqid();
        mkdir("{$dir}/{$item->slug}", 0777, true);
        $manifest = [];
        foreach (range(1, 6) as $n) {
            $img = imagecreatetruecolor(300, 300);
            imagewebp($img, "{$dir}/{$item->slug}/0{$n}.webp");
            $manifest[] = ['file' => "0{$n}.webp", 'caption' => $n === 1 ? '' : "Knight {$n}"];
        }
        file_put_contents("{$dir}/{$item->slug}/manifest.json", json_encode($manifest));

        $this->artisan('library:gallery', ['--dir' => $dir, '--slug' => [$item->slug]])->assertSuccessful();

        $shots = $item->screenshots()->orderBy('sort_order')->get();
        $this->assertCount(6, $shots);
        $this->assertNull($shots[0]->caption);
        $this->assertSame('Knight 2', $shots[1]->caption);
        Storage::disk('public')->assertMissing('screenshots/old.webp');
        $this->get(route('items.show', $item))->assertOk()->assertSee('Knight 3')->assertSee('/ 6');
    }
}
