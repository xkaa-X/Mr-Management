<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_period_id' => ['sometimes', 'integer', 'min:1'],
            'financial_account_id' => ['required', 'integer', 'min:1'],
            'counter_account_id' => ['nullable', 'integer', 'min:1'],
            'budget_category_id' => ['nullable', 'integer', 'min:1'],
            'original_transaction_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['required', 'string', 'in:income,expense,transfer,refund'],
            'source' => ['sometimes', 'string', 'in:manual,csv,wallet'],
            'status' => ['sometimes', 'string', 'in:confirmed,pending,cancelled'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'min:1', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'transaction_at' => ['required', 'date_format:Y-m-d'],
            'external_reference' => ['nullable', 'string', 'max:191'],
        ];
    }
}
