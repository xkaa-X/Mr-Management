<?php

namespace App\Http\Requests\FinancialPeriod;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinancialPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'string', 'max:100'],
            'start_date' => ['required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => ['required_with:start_date', 'date_format:Y-m-d', 'after:start_date'],
            'reference_date' => ['sometimes', 'date_format:Y-m-d'],
            'payday_day' => ['sometimes', 'integer', 'min:1', 'max:31'],
            'set_active' => ['sometimes', 'boolean'],
        ];
    }
}
