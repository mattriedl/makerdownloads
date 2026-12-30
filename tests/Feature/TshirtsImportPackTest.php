<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Support\LinkContents;
use Database\Seeders\DefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TshirtsImportPackTest extends TestCase
{
    use RefreshDatabase;

    private string $src;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultsSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
        Category::create(['name' => 'T-Shirt Designs', 'is_active' => true]);

        $this->src = sys_get_temp_dir().'/dd-tshirts-'.uniqid();
        mkdir("{$this->src}/designs", 0777, true);
        foreach (['tiger-face-t-shirt-design', 'durer-rhinoceros-t-shirt-design'] as $slug) {
            $zip = new \ZipArchive;
            $zip->open("{$this->src}/designs/{$slug}.zip", \ZipArchive::CREATE);
            $zip->addFromString("{$slug}.png", str_repeat('p', 5000));
            if ($slug === 'tiger-face-t-shirt-design') {
                $zip->addFromString("{$slug}.svg", '<svg/>');
            }
            $zip->addFromString('README.txt', 'readme');
            $zip->close();
            mkdir("{$this->src}/images/{$slug}", 0777, true);
            foreach (['thumb', 'shot1', 'shot2'] as $f) {
                file_put_contents("{$this->src}/images/{$slug}/{$f}.webp", "{$slug}-{$f}");
            }
        }
    }

    public function test_pack_imports_published_and_scheduled_items(): void
    {
        $this->artisan('tshirts:import-pack', ['--manifest' => 'tests/fixtures/tshirt-pack.json', '--src' => $this->src, '--per-day' => 4])
            ->expectsOutputToContain('Published 1, scheduled 1, skipped 0.')
            ->assertSuccessful();

        $tiger = Item::where('slug', 'tiger-face-t-shirt-design')->firstOrFail();
        $this->assertSame('published', $tiger->status);
        $this->assertSame('Animals & Pets', $tiger->category->name);
        $this->assertSame('T-Shirt Designs', $tiger->category->parent->name);
        $this->assertSame('PNG, SVG', $tiger->file_type);
        $this->assertSame(0, (int) $tiger->download_count);
        $this->assertLessThanOrEqual(70, mb_strlen($tiger->seo_title));
        $this->assertGreaterThanOrEqual(150, mb_strlen($tiger->seo_description));
        $this->assertLessThanOrEqual(160, mb_strlen($tiger->seo_description));
        $this->assertStringContainsString('openclipart.org/detail/13252/tiger', $tiger->description);
        $this->assertNotNull($tiger->thumbnail);
        $this->assertCount(2, $tiger->screenshots);
        $this->assertEqualsCanonicalizing(['PNG', 'SVG'], $tiger->tags->pluck('name')->all());

        $link = $tiger->links()->firstOrFail();
        $this->assertSame(ItemLink::TYPE_HOSTED, $link->type);
        Storage::disk('local')->assertExists($link->file_path);
        $c = LinkContents::for($link);
        $this->assertSame('zip', $c['delivery']);
        $this->assertSame(3, $c['files']);
        $this->assertStringContainsString('1 PNG', $c['summary']);

        $fuji = Item::where('slug', 'durer-rhinoceros-t-shirt-design')->firstOrFail();
        $this->assertSame('scheduled', $fuji->status);
        $this->assertTrue($fuji->published_at->isFuture());
        $this->assertTrue($fuji->published_at->lt(now()->addDays(3)));   // re-timed into the daily mix
        $this->assertSame('PNG', $fuji->file_type);
        $this->assertStringContainsString('269 dpi', $fuji->description);

        // public page shows the item and its download option
        $this->get('/download/tiger-face-t-shirt-design')->assertOk()->assertSee('Tiger Face T-Shirt Design')->assertSee('.zip');

        // running again skips what exists
        $this->artisan('tshirts:import-pack', ['--manifest' => 'tests/fixtures/tshirt-pack.json', '--src' => $this->src])
            ->expectsOutputToContain('Published 0, scheduled 0, skipped 2.')
            ->assertSuccessful();
        $this->assertSame(2, Item::count());
    }
}
