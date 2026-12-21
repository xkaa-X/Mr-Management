<?php

namespace App\Http\Requests\FinancialAccount;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFinancialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:1', 'max:100'],
            'type' => ['sometimes', 'string', 'in:cash,bank,e-wallet'],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'masked_number' => ['nullable', 'string', 'max:32'],
            'opening_balance' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
