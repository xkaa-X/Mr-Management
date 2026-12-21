<?php

namespace App\Http\Requests\Wishlist;

use Illuminate\Foundation\Http\FormRequest;

class StoreWishlistContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_account_id' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:1'],
            'contributed_at' => ['sometimes', 'date_format:Y-m-d'],
            'source' => ['sometimes', 'string', 'in:earmark,transfer'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
