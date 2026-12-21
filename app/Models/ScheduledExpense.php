<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledExpense extends Model
{
    protected $fillable = [
        'user_id',
        'recurring_template_id',
        'financial_period_id',
        'transaction_id',
        'due_date',
        'expected_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'expected_amount' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recurringTemplate(): BelongsTo
    {
        return $this->belongsTo(RecurringExpenseTemplate::class, 'recurring_template_id');
    }

    public function financialPeriod(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
