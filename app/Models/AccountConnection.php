<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountConnection extends Model
{
    protected $fillable = [
        'user_id',
        'financial_account_id',
        'provider',
        'status',
        'external_account_ref',
        'encrypted_token',
        'consent_at',
        'last_synced_at',
        'disconnected_at',
    ];

    protected $hidden = [
        'encrypted_token',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_token' => 'encrypted',
            'consent_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'disconnected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }
}
