<?php

namespace App\Models;

use App\Enums\SupportCaseStatus;
use App\Enums\SupportCaseType;
use App\Enums\SupportResolution;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Support, warranty and return requests (PRD §6.10). */
class SupportCase extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'type', 'order_id', 'order_item_id', 'subject'];

    protected $attributes = ['status' => 'OPEN', 'resolution' => null, 'assigned_to' => null, 'resolved_at' => null];

    protected function casts(): array
    {
        return [
            'type' => SupportCaseType::class,
            'status' => SupportCaseStatus::class,
            'resolution' => SupportResolution::class,
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $c) {
            $prefix = match ($c->type) {
                SupportCaseType::WARRANTY => 'WTY',
                SupportCaseType::RETURN => 'RMA',
                default => 'SUP',
            };
            $c->reference ??= $prefix.'-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('created_at');
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [SupportCaseStatus::RESOLVED, SupportCaseStatus::REJECTED, SupportCaseStatus::CLOSED], true);
    }
}
