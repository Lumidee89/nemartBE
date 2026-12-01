<?php

namespace App\Http\Resources;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Banner */
class BannerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'cta_label' => $this->cta_label,
            'link' => ['type' => $this->link_type, 'value' => $this->link_type === 'none' ? null : $this->link_value],
            'image_url' => $this->image_url,
            'theme' => $this->theme,
        ];
    }
}
