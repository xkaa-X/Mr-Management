<?php

namespace App\Http\Resources\Transaction;

use App\Http\Resources\Budget\BudgetCategoryResource;
use App\Http\Resources\FinancialAccount\FinancialAccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'financial_period_id' => $this->financial_period_id,
            'financial_account_id' => $this->financial_account_id,
            'counter_account_id' => $this->counter_account_id,
            'budget_category_id' => $this->budget_category_id,
            'original_transaction_id' => $this->original_transaction_id,
            'type' => $this->type,
            'source' => $this->source,
            'status' => $this->status,
            'amount' => (int) $this->amount,
            'description' => $this->description,
            'notes' => $this->notes,
            'transaction_at' => $this->transaction_at?->toDateString(),
            'transfer_group_id' => $this->transfer_group_id,
            'external_reference' => $this->external_reference,
            'account' => new FinancialAccountResource($this->whenLoaded('financialAccount')),
            'counter_account' => new FinancialAccountResource($this->whenLoaded('counterAccount')),
            'category' => new BudgetCategoryResource($this->whenLoaded('budgetCategory')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
