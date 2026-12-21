<?php

namespace App\Http\Resources\Import;

use App\Http\Resources\FinancialAccount\FinancialAccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountConnectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'financial_account_id' => $this->financial_account_id,
            'provider' => $this->provider,
            'status' => $this->status,
            'external_account_ref' => $this->external_account_ref,
            'consent_at' => $this->consent_at?->toIso8601String(),
            'last_synced_at' => $this->last_synced_at?->toIso8601String(),
            'disconnected_at' => $this->disconnected_at?->toIso8601String(),
            'account' => new FinancialAccountResource($this->whenLoaded('financialAccount')),
        ];
    }
}
