<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\Post;
use Illuminate\Console\Command;

/**
 * Scheduled items and posts already show on the site once their publish time passes, but nothing
 * else notices that moment: search engines are not pinged (IndexNow) and cached lists such as the
 * homepage keep showing the old set. This flips each due one to "published", so its normal save
 * hooks run (IndexNow ping, cache flush). Runs every 15 minutes (routes/console.php).
 */
class ReleaseScheduled extends Command
{
    protected $signature = 'content:release-scheduled';

    protected $description = 'Publish scheduled items and posts whose time has come (pings search engines, refreshes cached lists)';

    public function handle(): int
    {
        $released = 0;
        foreach ([Item::class, Post::class] as $model) {
            $model::query()
                ->where('status', 'scheduled')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderBy('published_at')
                ->each(function ($record) use (&$released) {
                    $record->status = 'published';
                    $record->save();
                    $released++;
                });
        }

        if ($released) {
            $this->info("Released {$released} scheduled item(s)/post(s).");
        }

        return self::SUCCESS;
    }
}
