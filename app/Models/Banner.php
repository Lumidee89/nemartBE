<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory, HasUuids;

    public const LINK_TYPES = ['none', 'category', 'product', 'url'];

    public const THEMES = ['dark', 'brand', 'light'];

    public const MAX_ACTIVE = 8;

    protected $fillable = ['title', 'subtitle', 'cta_label', 'link_type', 'link_value', 'image_path', 'theme', 'sort_order', 'is_active', 'starts_at', 'ends_at', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** Active and inside its schedule window, in display order. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort_order')->orderBy('created_at');
    }

    public function getImageUrlAttribute(): ?string
    {
        return MediaUrl::for($this->image_path);
    }
}
