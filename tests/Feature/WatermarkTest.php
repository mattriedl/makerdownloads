<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemScreenshot;
use App\Support\Images;
use App\Support\Settings;
use Database\Seeders\DefaultsSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WatermarkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DefaultsSeeder::class, DemoSeeder::class]);
    }

    private function whiteImage(string $name, int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        ob_start();
        imagepng($img);
        Storage::disk('public')->put("shots/{$name}", ob_get_clean());

        return "shots/{$name}";
    }

    public function test_item_previews_are_watermarked_copies_and_originals_stay_untouched(): void
    {
        Storage::fake('public');
        $path = $this->whiteImage('shot.png', 1600, 1000);
        $original = Storage::disk('public')->get($path);
        $item = Item::published()->firstOrFail();
        $item->update(['thumbnail' => $path]);
        ItemScreenshot::create(['item_id' => $item->id, 'path' => $path, 'sort_order' => 0]);

        $html = $this->get('/download/'.$item->slug)->assertOk()->getContent();

        $big = Images::resizedPath($path, 1200, true);
        $this->assertStringContainsString('storage/'.$big, $html);
        $this->assertStringContainsString('storage/'.Images::resizedPath($path, 1920, true), $html, 'the full-screen view uses a marked copy');
        $this->assertStringNotContainsString('storage/'.$path.'"', $html, 'the original is not linked from the page');
        $this->assertStringNotContainsString('storage/'.$path.'?', $html);

        // The marked copy is no longer plain white; the original file is unchanged.
        $copy = imagecreatefromstring(Storage::disk('public')->get($big));
        $w = imagesx($copy);
        $h = imagesy($copy);
        $changed = 0;
        for ($x = (int) ($w * 0.6); $x < $w; $x += 2) {
            for ($y = (int) ($h * 0.9); $y < $h; $y += 2) {
                if ((imagecolorat($copy, $x, $y) & 0xFFFFFF) !== 0xFFFFFF) {
                    $changed++;
                }
            }
        }
        $this->assertGreaterThan(20, $changed, 'corner text drawn');
        $this->assertSame($original, Storage::disk('public')->get($path));

        // Small list icons are not marked, but their names are keyed too, so no address on the page
        // follows from the original's.
        $this->assertStringContainsString('storage/'.Images::resizedPath($path, 192, false, true), $html);
        $this->assertStringNotContainsString(preg_replace('/\.[^.]+$/', '', $path), $html);
    }

    public function test_watermarks_can_be_turned_off(): void
    {
        Storage::fake('public');
        app(Settings::class)->set('image_watermark', false, 'general');
        $path = $this->whiteImage('plain.png', 1300, 900);

        $this->assertStringContainsString(Images::resizedPath($path, 1200, false, true), Images::preview($path, 1200));
        $this->assertStringNotContainsString('/'.Images::WATERMARK_DIR.'/', Images::preview($path, 1200));
    }
}
