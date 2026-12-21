<?php

namespace App\Http\Resources\RecurringExpense;

use App\Http\Resources\Budget\BudgetCategoryResource;
use App\Http\Resources\FinancialAccount\FinancialAccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecurringExpenseTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'budget_category_id' => $this->budget_category_id,
            'financial_account_id' => $this->financial_account_id,
            'title' => $this->title,
            'amount' => (int) $this->amount,
            'due_day' => (int) $this->due_day,
            'frequency' => $this->frequency,
            'is_active' => (bool) $this->is_active,
            'next_due_date' => $this->next_due_date?->toDateString(),
            'category' => new BudgetCategoryResource($this->whenLoaded('budgetCategory')),
            'account' => new FinancialAccountResource($this->whenLoaded('financialAccount')),
        ];
    }
}
