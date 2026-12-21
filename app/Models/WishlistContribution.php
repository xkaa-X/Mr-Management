<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistContribution extends Model
{
    protected $fillable = [
        'user_id',
        'wishlist_item_id',
        'financial_account_id',
        'amount',
        'contributed_at',
        'source',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'contributed_at' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }

    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class);
    }
}
