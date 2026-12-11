<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * One-time refresh of the Cookie Policy and Privacy Policy from tools/legal, which now
 * describe the cookie banner (App\Support\Consent). Only pages that already exist are updated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('pages:load-legal', ['--only' => 'cookie-policy,privacy-policy', '--existing' => true]);
    }

    public function down(): void
    {
        // The previous text is in git history (tools/legal).
    }
};
