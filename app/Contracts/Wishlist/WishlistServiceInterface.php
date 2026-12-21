<?php

namespace App\Contracts\Wishlist;

use App\Models\WishlistContribution;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Collection;

interface WishlistServiceInterface
{
    public function listWishlists(int $userId): Collection;

    public function createWishlist(int $userId, array $data): WishlistItem;

    public function getWishlist(int $userId, int $wishlistId): WishlistItem;

    public function updateWishlist(int $userId, int $wishlistId, array $data): WishlistItem;

    public function deleteWishlist(int $userId, int $wishlistId): void;

    public function addContribution(int $userId, int $wishlistId, array $data): WishlistContribution;
}
