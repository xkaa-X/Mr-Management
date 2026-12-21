<?php

namespace App\Http\Resources\RecurringExpense;

use App\Http\Resources\Transaction\TransactionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduledExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'recurring_template_id' => $this->recurring_template_id,
            'financial_period_id' => $this->financial_period_id,
            'transaction_id' => $this->transaction_id,
            'due_date' => $this->due_date?->toDateString(),
            'expected_amount' => (int) $this->expected_amount,
            'status' => $this->status,
            'template' => new RecurringExpenseTemplateResource($this->whenLoaded('recurringTemplate')),
            'transaction' => new TransactionResource($this->whenLoaded('transaction')),
        ];
    }
}
