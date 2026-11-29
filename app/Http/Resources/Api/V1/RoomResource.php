<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'title' => $this->title,
            'slug' => $this->slug,
            'badge_tag' => $this->badge_tag,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'price_per_night' => $this->price_per_night,
            'capacity' => $this->capacity,
            'rating' => $this->rating,
            'image_url' => $this->image_url,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
        ];
    }
}