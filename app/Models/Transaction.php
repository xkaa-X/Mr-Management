<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'financial_period_id',
        'financial_account_id',
        'counter_account_id',
        'budget_category_id',
        'original_transaction_id',
        'type',
        'source',
        'status',
        'amount',
        'description',
        'notes',
        'transaction_at',
        'transfer_group_id',
        'external_reference',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_at' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function financialPeriod(): BelongsTo
    {
        return $this->belongsTo(FinancialPeriod::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'counter_account_id');
    }

    public function budgetCategory(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class);
    }

    public function originalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'original_transaction_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Transaction::class, 'original_transaction_id');
    }

    public function scheduledExpense(): HasOne
    {
        return $this->hasOne(ScheduledExpense::class);
    }
}
