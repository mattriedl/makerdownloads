<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A record of each cookie choice, so the site can show when and how consent was given. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('consent_id')->index(); // random id kept in the visitor's consent cookie
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('version');
            $table->json('choices'); // category => true/false
            $table->string('method', 20); // accept_all, reject_all, custom, opt_out
            $table->string('region', 10)->nullable(); // optin / optout
            $table->string('country', 2)->nullable();
            $table->boolean('gpc')->default(false);
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_logs');
    }
};
