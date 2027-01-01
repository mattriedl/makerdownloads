<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Item;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Re-times every scheduled item so each day's releases mix all top categories instead of
 * publishing one category's batch after another. Each day takes up to its quota from every top
 * category (sub-categories alternate inside a category), unused quota goes to the categories with
 * the most items waiting, and the day's items are interleaved and spread evenly over the release
 * window. Items keep their order inside a category. Today only gets what is left of its allowance.
 * With --equal, each day is split evenly between the categories that still have items waiting.
 * With --proportional, each day is split in proportion to what each category has waiting, so every
 * category runs out on the same day.
 */
class MixSchedule extends Command
{
    protected $signature = 'content:mix-schedule
        {--per-day=25 : Releases per day}
        {--quota= : Per top category, e.g. "CNC Models=10,T-Shirt Designs=5" (others share the rest)}
        {--equal : Split each day equally between the top categories that have items waiting}
        {--proportional : Split each day in proportion to what each category has waiting, so all finish together}
        {--hours=7-21 : Daily release window (local hours)}
        {--tz=America/Los_Angeles : Time zone of the window}
        {--dry-run : Show the plan without saving}';

    protected $description = 'Spread scheduled items so every day mixes all categories';

    public function handle(): int
    {
        $perDay = max(1, (int) $this->option('per-day'));
        $tz = (string) $this->option('tz');
        [$from, $to] = array_map('intval', explode('-', (string) $this->option('hours')) + [1 => 21]);
        $quota = [];
        foreach (array_filter(explode(',', (string) $this->option('quota'))) as $pair) {
            [$name, $n] = array_map('trim', explode('=', $pair, 2)) + [1 => 0];
            $quota[$name] = max(0, (int) $n);
        }

        $items = Item::where('status', Item::STATUS_SCHEDULED)->where('published_at', '>', now())
            ->orderBy('published_at')->orderBy('id')->get(['id', 'category_id', 'published_at']);
        if ($items->isEmpty()) {
            $this->info('Nothing scheduled.');

            return self::SUCCESS;
        }

        // queue per top category, sub-categories interleaved, original order kept inside each
        $top = [];
        foreach ($items as $item) {
            [$t, $sub] = $this->topOf($item->category_id);
            $top[$t][$sub][] = $item->id;
        }
        $queues = [];
        foreach ($top as $t => $subs) {
            $queues[$t] = $this->interleave(array_values($subs));
        }

        // --proportional: one order where item j of a category with n items sits at (j+1)/n, so each
        // category is spread evenly over the whole run and every category's last item comes at the end.
        $global = [];
        $catOf = [];
        if ($this->option('proportional')) {
            $keyed = [];
            foreach ($queues as $t => $q) {
                $n = count($q);
                foreach ($q as $j => $id) {
                    $keyed[] = [($j + 1) / $n, -$n, $id];
                    $catOf[$id] = $t;
                }
            }
            usort($keyed, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
            $global = array_column($keyed, 2);
            $queues = ['all' => $global];
        }
        $this->catOf = $catOf;

        // days
        $now = CarbonImmutable::now($tz);
        $day = $now->startOfDay();
        $releasedToday = Item::where('status', Item::STATUS_PUBLISHED)
            ->where('published_at', '>=', $day->utc())->count();
        $plan = [];
        $first = true;
        while (array_sum(array_map('count', $queues)) > 0) {
            $windowStart = $day->setTime($from, 0);
            $windowEnd = $day->setTime($to, 0);
            $slots = $perDay;
            $start = $windowStart;
            if ($first) {
                $first = false;
                $slots = max(0, $perDay - $releasedToday);
                $start = $now->max($windowStart)->addMinute();
                if ($slots === 0 || $start->gte($windowEnd)) {
                    $day = $day->addDay();

                    continue;
                }
            }

            $dayQuota = $quota;
            if ($this->option('equal')) {
                // Equal shares for every category with items left; spare slots go to whoever has most waiting.
                $waiting = array_keys(array_filter($queues, 'count'));
                $share = $waiting ? intdiv($slots, count($waiting)) : 0;
                $dayQuota = array_fill_keys($waiting, $share) + $quota;
            }
            if ($this->option('proportional')) {
                // take the next $slots from the single proportional order (see below)
                $picked = $this->spreadIds(array_splice($global, 0, $slots));
                $queues = ['all' => $global];
            } else {
                $picked = $this->pickDay($queues, $dayQuota, $slots);
            }
            $gap = $start->diffInSeconds($windowEnd) / max(1, count($picked));
            foreach ($picked as $i => $id) {
                $plan[$id] = $start->addSeconds((int) round($gap * $i))->setSecond(0);
            }
            $day = $day->addDay();
        }

        $byDay = [];
        foreach ($plan as $id => $at) {
            $byDay[$at->toDateString()] = ($byDay[$at->toDateString()] ?? 0) + 1;
        }
        $this->info(count($plan).' items over '.count($byDay).' days, '.array_key_first($byDay).' to '.array_key_last($byDay).'.');
        if ($this->option('dry-run')) {
            foreach (array_slice($byDay, 0, 3, true) as $d => $n) {
                $this->line("  {$d}: {$n}");
            }

            return self::SUCCESS;
        }
        foreach ($plan as $id => $at) {
            Item::whereKey($id)->update(['published_at' => $at->utc()]);   // no model events: still scheduled
        }

        return self::SUCCESS;
    }

    /** One day's ids, interleaved across categories. */
    private function pickDay(array &$queues, array $quota, int $slots): array
    {
        $take = [];
        $free = $slots;
        foreach ($queues as $t => $q) {
            if (isset($quota[$t])) {
                $take[$t] = min($quota[$t], count($q), $free);
                $free -= $take[$t];
            }
        }
        // categories without a quota, then any spare slots: to whoever has the most waiting
        while ($free > 0) {
            $best = null;
            foreach ($queues as $t => $q) {
                $left = count($q) - ($take[$t] ?? 0);
                if ($left > 0 && ($best === null || $left > $best[1])) {
                    $best = [$t, $left];
                }
            }
            if ($best === null) {
                break;
            }
            $take[$best[0]] = ($take[$best[0]] ?? 0) + 1;
            $free--;
        }

        $lists = [];
        foreach ($take as $t => $n) {
            if ($n > 0) {
                $lists[] = array_splice($queues[$t], 0, $n);
            }
        }

        return $this->spread($lists);
    }

    private array $catOf = [];

    /** Re-order one day's ids so each category is spread through the day. */
    private function spreadIds(array $ids): array
    {
        $lists = [];
        foreach ($ids as $id) {
            $lists[$this->catOf[$id] ?? ''][] = $id;
        }

        return $this->spread(array_values($lists));
    }

    /** Round-robin merge (keeps each list's order). */
    private function interleave(array $lists): array
    {
        $out = [];
        for ($i = 0; $lists; $i++) {
            foreach ($lists as $k => $list) {
                if ($i < count($list)) {
                    $out[] = $list[$i];
                } else {
                    unset($lists[$k]);
                }
            }
        }

        return $out;
    }

    /** Merge lists so each one is spread evenly through the day, not bunched. */
    private function spread(array $lists): array
    {
        $keyed = [];
        foreach ($lists as $list) {
            $n = count($list);
            foreach ($list as $i => $id) {
                $keyed[] = [($i + 0.5) / $n, $n, $id];
            }
        }
        usort($keyed, fn ($a, $b) => [$a[0], $b[1]] <=> [$b[0], $a[1]]);

        return array_column($keyed, 2);
    }

    private array $tops = [];

    /** [top category name, sub-category id] for a category id. */
    private function topOf(?int $categoryId): array
    {
        if (! isset($this->tops[$categoryId])) {
            $cat = Category::find($categoryId);
            $sub = $categoryId;
            while ($cat && $cat->parent_id) {
                $sub = $cat->id;
                $cat = Category::find($cat->parent_id);
            }
            $this->tops[$categoryId] = [$cat?->name ?? 'Other', $sub];
        }

        return $this->tops[$categoryId];
    }
}
