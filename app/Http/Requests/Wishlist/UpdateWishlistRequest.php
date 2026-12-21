<?php

namespace App\Http\Requests\Wishlist;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWishlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:1', 'max:150'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:512'],
            'icon' => ['nullable', 'string', 'max:50'],
            'target_amount' => ['sometimes', 'integer', 'min:1'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', 'in:active,completed,cancelled'],
        ];
    }
}
