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
            'image_path' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:50'],
            'target_amount' => ['sometimes', 'integer', 'min:1'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', 'in:active,completed,cancelled'],
        ];
    }
}
