<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringExpenseTemplate extends Model
{
    protected $fillable = [
        'user_id',
        'budget_category_id',
        'financial_account_id',
        'title',
        'amount',
        'due_day',
        'frequency',
        'is_active',
        'next_due_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_day' => 'integer',
            'is_active' => 'boolean',
            'next_due_date' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function budgetCategory(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function scheduledExpenses(): HasMany
    {
        return $this->hasMany(ScheduledExpense::class, 'recurring_template_id');
    }
}
