<?php

namespace App\Http\Requests\FinancialProfile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFinancialProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'currency_code' => ['sometimes', 'string', 'size:3', 'in:IDR,USD,SGD,MYR'],
            'payday_day' => ['sometimes', 'integer', 'min:1', 'max:31'],
            'default_monthly_income' => ['sometimes', 'integer', 'min:0'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'data_source_preference' => ['sometimes', 'string', 'in:manual,csv,mock_wallet'],
        ];
    }
}
