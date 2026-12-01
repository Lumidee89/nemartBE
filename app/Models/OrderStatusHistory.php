<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Every order status change, attributable to an actor or system event (PRD §6.5). */
class OrderStatusHistory extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['from_status', 'to_status', 'actor_id', 'source', 'note'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
