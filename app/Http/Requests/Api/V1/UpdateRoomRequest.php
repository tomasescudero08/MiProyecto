<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'exists:categories,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', Rule::unique('rooms', 'slug')->ignore($this->route('room'))],
            'badge_tag' => ['nullable', 'string', 'max:50'],
            'description' => ['sometimes', 'string'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'price_per_night' => ['sometimes', 'numeric', 'min:0'],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'rating' => ['sometimes', 'numeric', 'between:0,5'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}