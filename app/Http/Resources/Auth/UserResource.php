<?php

namespace App\Http\Resources\Auth;

use App\Http\Resources\FinancialProfile\FinancialProfileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'financial_profile' => new FinancialProfileResource($this->whenLoaded('financialProfile')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
