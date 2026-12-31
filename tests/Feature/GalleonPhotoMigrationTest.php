<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemScreenshot;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleonPhotoMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function picture(string $path, int $w, int $h, bool $stripes): void
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $black = imagecolorallocate($img, 0, 0, 0);
        for ($x = 0; $x < $w; $x += (int) ($w / 6)) {
            $stripes ? imagefilledrectangle($img, $x, 0, $x + (int) ($w / 12), $h, $black) : imagefilledrectangle($img, 0, $x * $h / $w, $w, $x * $h / $w + $h / 12, $black);
        }
        ob_start();
        imagepng($img);
        Storage::disk('public')->put($path, ob_get_clean());
    }

    public function test_the_frigate_photo_leaves_the_galleon_gallery_only(): void
    {
        $this->seed(DefaultsSeeder::class);
        Storage::fake('public');
        $cat = Category::create(['name' => 'Terrain & Scenery', 'slug' => 'terrain-scenery', 'is_active' => true]);
        $this->picture('items/frigate.png', 600, 600, true);
        $this->picture('screenshots/frigate-photo.png', 900, 900, true);   // same photo, other size
        $this->picture('screenshots/galleon-parts.png', 900, 900, false);
        $frigate = new Item(['category_id' => $cat->id, 'title' => 'Frigate MK2 from Printed Scenery', 'slug' => 'frigate', 'thumbnail' => 'items/frigate.png', 'status' => 'published']);
        $frigate->id = 291;
        $frigate->save();
        $galleon = new Item(['category_id' => $cat->id, 'title' => 'Galleon from Printed Scenery', 'slug' => 'galleon', 'status' => 'published']);
        $galleon->id = 294;
        $galleon->save();
        ItemScreenshot::create(['item_id' => 294, 'path' => 'screenshots/frigate-photo.png', 'sort_order' => 1]);
        ItemScreenshot::create(['item_id' => 294, 'path' => 'screenshots/galleon-parts.png', 'sort_order' => 2]);

        config(['app.url' => 'https://makerdownloads.com']);
        $m = require database_path('migrations/2026_12_31_000400_drop_frigate_photo_from_galleon.php');
        $m->up();

        $this->assertSame(['screenshots/galleon-parts.png'], ItemScreenshot::where('item_id', 294)->pluck('path')->all());
        Storage::disk('public')->assertExists('screenshots/frigate-photo.png');
    }
}
