<?php

namespace App\Contracts\Wishlist;

use App\Models\WishlistContribution;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Collection;

interface WishlistRepositoryInterface
{
    public function listForUser(int $userId): Collection;

    public function findForUser(int $userId, int $wishlistId): ?WishlistItem;

    public function create(array $data): WishlistItem;

    public function update(WishlistItem $item, array $data): WishlistItem;

    public function delete(WishlistItem $item): void;

    public function addContribution(array $data): WishlistContribution;
}
