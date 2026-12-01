<?php

namespace App\Models;

use App\Enums\ComplianceStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Compliance decision record: reviewer, timestamp, decision and reason (PRD §6.15).
 */
class ProductApproval extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['product_id', 'reviewer_id', 'decision', 'reason', 'valid_until'];

    protected function casts(): array
    {
        return [
            'decision' => ComplianceStatus::class,
            'valid_until' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
