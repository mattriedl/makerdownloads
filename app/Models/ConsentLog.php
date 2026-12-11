<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/** One cookie choice a visitor made in the consent banner (App\Support\Consent). */
class ConsentLog extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['choices' => 'array', 'gpc' => 'boolean'];
    }

    /** Kept two years: long enough to show consent for any choice that is still in use. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYears(2));
    }
}
