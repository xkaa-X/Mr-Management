<?php

namespace App\Http\Resources\Wishlist;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishlistContributionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wishlist_item_id' => $this->wishlist_item_id,
            'financial_account_id' => $this->financial_account_id,
            'amount' => (int) $this->amount,
            'contributed_at' => $this->contributed_at?->toDateString(),
            'source' => $this->source,
            'note' => $this->note,
        ];
    }
}
