<?php

namespace App\Http\Resources\Budget;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'financial_period_id' => $this->financial_period_id,
            'budget_category_id' => $this->budget_category_id,
            'planned_amount' => (int) $this->planned_amount,
            'notes' => $this->notes,
            'category' => new BudgetCategoryResource($this->whenLoaded('budgetCategory')),
        ];
    }
}
