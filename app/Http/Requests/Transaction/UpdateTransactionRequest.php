<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_account_id' => ['sometimes', 'integer', 'min:1'],
            'budget_category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', 'in:confirmed,pending,cancelled'],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'description' => ['sometimes', 'string', 'min:1', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'transaction_at' => ['sometimes', 'date_format:Y-m-d'],
        ];
    }
}
