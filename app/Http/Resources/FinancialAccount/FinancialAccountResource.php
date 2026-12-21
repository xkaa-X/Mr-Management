<?php

namespace App\Http\Resources\FinancialAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinancialAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'provider_name' => $this->provider_name,
            'masked_number' => $this->masked_number,
            'opening_balance' => (int) $this->opening_balance,
            'current_balance' => $this->when(isset($this->current_balance), (int) $this->current_balance),
            'is_active' => (bool) $this->is_active,
        ];
    }
}
