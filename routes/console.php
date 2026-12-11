<?php

use Illuminate\Support\Facades\Schedule;

// Each site's cron runs `php artisan schedule:run` every minute (set up by deploy/new-site.sh).

// Nightly dead-link check; emails the admin when links newly break.
Schedule::command('links:check')->dailyAt('02:15')->withoutOverlapping(120)->runInBackground();

// Scheduled items/posts go live on their own; this makes each one ping IndexNow and refresh cached lists.
Schedule::command('content:release-scheduled')->everyFifteenMinutes()->withoutOverlapping(10);

// Housekeeping
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('model:prune', ['--model' => [\App\Models\ConsentLog::class]])->daily();
