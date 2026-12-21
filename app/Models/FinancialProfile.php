<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialProfile extends Model
{
    protected $fillable = [
        'user_id',
        'currency_code',
        'payday_day',
        'default_monthly_income',
        'timezone',
        'data_source_preference',
    ];

    protected function casts(): array
    {
        return [
            'payday_day' => 'integer',
            'default_monthly_income' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
