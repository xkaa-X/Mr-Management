<?php

namespace App\Http\Requests\RecurringExpense;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecurringTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:1', 'max:150'],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'due_day' => ['sometimes', 'integer', 'min:1', 'max:31'],
            'frequency' => ['sometimes', 'string', 'in:monthly,weekly,yearly'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
