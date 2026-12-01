<?php

namespace App\Models;

use App\Enums\RfqStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Rfq extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'contact_name', 'email', 'phone', 'company',
        'delivery_location', 'needed_by', 'notes', 'status',
    ];

    protected $attributes = [
        'status' => 'SUBMITTED',
    ];

    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'needed_by' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Rfq $rfq) {
            $rfq->reference ??= 'RFQ-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
            $rfq->status ??= RfqStatus::SUBMITTED;
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
