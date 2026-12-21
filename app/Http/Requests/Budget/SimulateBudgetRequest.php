<?php

namespace App\Http\Requests\Budget;

use Illuminate\Foundation\Http\FormRequest;

class SimulateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'simulated_income' => ['required', 'integer', 'min:0'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.budget_category_id' => ['required', 'integer', 'min:1'],
            'allocations.*.planned_amount' => ['required', 'integer', 'min:0'],
            'allocations.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
