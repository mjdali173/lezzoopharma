<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeatureResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'icon' => $this->icon,
            'link' => $this->link,
            'sort_order' => $this->sort_order,
            'status' => $this->status,
            'image' => $this->getFirstMediaUrl('feature'),
            'thumb' => $this->getFirstMediaUrl('feature', 'thumb'),
            'cover' => $this->getFirstMediaUrl('feature', 'cover'),
        ];
    }
}
