<?php

namespace App\Http\Requests\RecurringExpense;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecurringTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'budget_category_id' => ['required', 'integer', 'min:1'],
            'financial_account_id' => ['nullable', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:1', 'max:150'],
            'amount' => ['required', 'integer', 'min:1'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'frequency' => ['sometimes', 'string', 'in:monthly,weekly,yearly'],
            'is_active' => ['sometimes', 'boolean'],
            'next_due_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
