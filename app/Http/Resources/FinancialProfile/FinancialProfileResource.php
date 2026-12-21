<?php

namespace App\Http\Resources\FinancialProfile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinancialProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'currency_code' => $this->currency_code,
            'payday_day' => (int) $this->payday_day,
            'default_monthly_income' => (int) $this->default_monthly_income,
            'timezone' => $this->timezone,
            'data_source_preference' => $this->data_source_preference,
        ];
    }
}
