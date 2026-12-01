<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Stored response for a client-supplied Idempotency-Key (kept 24 hours). */
class IdempotencyKey extends Model
{
    use MassPrunable;

    public const TTL_HOURS = 24;

    protected $fillable = ['user_id', 'key', 'route', 'request_hash', 'response_status', 'response_headers', 'response_body', 'completed_at'];

    protected function casts(): array
    {
        return ['response_headers' => 'array', 'completed_at' => 'datetime'];
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subHours(self::TTL_HOURS));
    }
}
