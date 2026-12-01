<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasUuids;

    protected $fillable = ['payment_id', 'order_id', 'amount', 'reason', 'is_automatic', 'requested_by'];

    protected $hidden = ['gateway_response'];

    protected $attributes = ['status' => 'PENDING', 'gateway_reference' => null, 'processed_at' => null];

    protected function casts(): array
    {
        return [
            'status' => RefundStatus::class,
            'is_automatic' => 'boolean',
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
