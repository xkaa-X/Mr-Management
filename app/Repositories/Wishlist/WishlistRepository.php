<?php

namespace App\Repositories\Wishlist;

use App\Contracts\Wishlist\WishlistRepositoryInterface;
use App\Models\WishlistContribution;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Collection;

class WishlistRepository implements WishlistRepositoryInterface
{
    public function listForUser(int $userId): Collection
    {
        return WishlistItem::query()
            ->with(['contributions' => fn ($q) => $q->orderByDesc('contributed_at')])
            ->withSum('contributions as saved_amount', 'amount')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function findForUser(int $userId, int $wishlistId): ?WishlistItem
    {
        return WishlistItem::query()
            ->with(['contributions' => fn ($q) => $q->orderByDesc('contributed_at')])
            ->withSum('contributions as saved_amount', 'amount')
            ->where('user_id', $userId)
            ->whereKey($wishlistId)
            ->first();
    }

    public function create(array $data): WishlistItem
    {
        return WishlistItem::create($data)->load('contributions');
    }

    public function update(WishlistItem $item, array $data): WishlistItem
    {
        $item->update($data);

        return $this->findForUser($item->user_id, $item->id);
    }

    public function delete(WishlistItem $item): void
    {
        $item->delete();
    }

    public function addContribution(array $data): WishlistContribution
    {
        return WishlistContribution::create($data);
    }
}
