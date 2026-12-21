<?php

namespace App\Http\Requests\Budget;

use Illuminate\Foundation\Http\FormRequest;

class ApplyBudgetSimulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirmed' => ['required', 'accepted'],
            'financial_period_id' => ['sometimes', 'integer', 'min:1'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.budget_category_id' => ['required', 'integer', 'min:1'],
            'allocations.*.planned_amount' => ['required', 'integer', 'min:0'],
            'allocations.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
