<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MixScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_day_mixes_all_categories(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-13 06:00', 'America/Los_Angeles'));
        $cnc = Category::create(['name' => 'CNC Models']);
        $beds = Category::create(['name' => 'Beds', 'parent_id' => $cnc->id]);
        $rings = Category::create(['name' => 'Rings', 'parent_id' => $cnc->id]);
        $shirts = Category::create(['name' => 'Shirts']);
        $minis = Category::create(['name' => 'Minis']);
        $t = now()->addDay();
        // queued one category after another, as library:import leaves them
        foreach ([[$beds, 20], [$rings, 20], [$shirts, 10], [$minis, 10]] as [$cat, $n]) {
            for ($i = 0; $i < $n; $i++) {
                Item::create(['category_id' => $cat->id, 'title' => "{$cat->name} {$i}", 'status' => 'scheduled', 'published_at' => $t = $t->addMinutes(30)]);
            }
        }

        $this->artisan('content:mix-schedule', ['--per-day' => 10, '--quota' => 'CNC Models=4,Shirts=3,Minis=3'])->assertSuccessful();

        $items = Item::with('category')->orderBy('published_at')->get();
        $days = $items->groupBy(fn ($i) => $i->published_at->setTimezone('America/Los_Angeles')->toDateString());
        $first = $days->first();
        $this->assertCount(10, $first);
        $this->assertSame(['Beds' => 2, 'Minis' => 3, 'Rings' => 2, 'Shirts' => 3],
            $first->countBy(fn ($i) => $i->category->name)->sortKeys()->all());
        foreach ($items as $item) {
            $h = (int) $item->published_at->setTimezone('America/Los_Angeles')->format('G');
            $this->assertTrue($h >= 7 && $h < 21);
            $this->assertSame('scheduled', $item->status);
        }
        // order inside a sub-category is kept
        $beds = $items->where('category_id', $beds->id)->pluck('title')->all();
        $this->assertSame('Beds 0', $beds[0]);
        $this->assertSame('Beds 19', end($beds));
        $this->assertCount(60, $items);
    }

    public function test_equal_splits_each_day_between_categories_with_items_left(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-13 06:00', 'America/Los_Angeles'));
        $t = now()->addDay();
        foreach ([['CNC', 40], ['Shirts', 9], ['Minis', 30]] as [$name, $n]) {
            $cat = Category::create(['name' => $name]);
            for ($i = 0; $i < $n; $i++) {
                Item::create(['category_id' => $cat->id, 'title' => "{$name} {$i}", 'status' => 'scheduled', 'published_at' => $t = $t->addMinutes(10)]);
            }
        }

        $this->artisan('content:mix-schedule', ['--per-day' => 9, '--equal' => true])->assertSuccessful();

        $days = Item::with('category')->orderBy('published_at')->get()
            ->groupBy(fn ($i) => $i->published_at->setTimezone('America/Los_Angeles')->toDateString())->values();
        // 3 a day each while all three have items; Shirts run out after 3 days and the others share its slots
        foreach ([0, 1, 2] as $d) {
            $this->assertSame(['CNC' => 3, 'Minis' => 3, 'Shirts' => 3], $days[$d]->countBy(fn ($i) => $i->category->name)->sortKeys()->all());
        }
        $this->assertSame(['CNC' => 5, 'Minis' => 4], $days[3]->countBy(fn ($i) => $i->category->name)->sortKeys()->all());
    }

    public function test_proportional_makes_every_category_finish_on_the_same_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-13 06:00', 'America/Los_Angeles'));
        $t = now()->addDay();
        foreach ([['CNC', 200], ['Shirts', 20], ['Minis', 1000], ['Laser', 980]] as [$name, $n]) {
            $cat = Category::create(['name' => $name]);
            for ($i = 0; $i < $n; $i++) {
                Item::create(['category_id' => $cat->id, 'title' => "{$name} {$i}", 'status' => 'scheduled', 'published_at' => $t = $t->addMinutes(1)]);
            }
        }

        $this->artisan('content:mix-schedule', ['--per-day' => 45, '--proportional' => true])->assertSuccessful();

        $items = Item::with('category')->get();
        $last = $items->groupBy(fn ($i) => $i->category->name)
            ->map(fn ($g) => $g->max('published_at')->setTimezone('America/Los_Angeles')->toDateString());
        $this->assertCount(1, $last->unique(), 'every category ends on the same day: '.json_encode($last));
        $days = $items->groupBy(fn ($i) => $i->published_at->setTimezone('America/Los_Angeles')->toDateString());
        $this->assertSame(45, $days->first()->count());
        $this->assertEqualsWithDelta(20, $days->first()->where('category.name', 'Minis')->count(), 1);
        $this->assertEqualsWithDelta(4, $days->first()->where('category.name', 'CNC')->count(), 1);
    }
}
