<?php

namespace App\Http\Controllers\Api\Wishlist;

use App\Contracts\Wishlist\WishlistServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wishlist\StoreWishlistContributionRequest;
use App\Http\Requests\Wishlist\StoreWishlistRequest;
use App\Http\Requests\Wishlist\UpdateWishlistRequest;
use App\Http\Resources\Wishlist\WishlistContributionResource;
use App\Http\Resources\Wishlist\WishlistItemResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly WishlistServiceInterface $wishlistService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->wishlistService->listWishlists($request->user()->id);

        return $this->successResponse(WishlistItemResource::collection($items));
    }

    public function store(StoreWishlistRequest $request): JsonResponse
    {
        $item = $this->wishlistService->createWishlist($request->user()->id, $request->validated());

        return $this->createdResponse(new WishlistItemResource($item), 'Wishlist berhasil ditambahkan.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $item = $this->wishlistService->getWishlist($request->user()->id, $id);

        return $this->successResponse(new WishlistItemResource($item));
    }

    public function update(UpdateWishlistRequest $request, int $id): JsonResponse
    {
        $item = $this->wishlistService->updateWishlist($request->user()->id, $id, $request->validated());

        return $this->successResponse(new WishlistItemResource($item), 'Wishlist diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->wishlistService->deleteWishlist($request->user()->id, $id);

        return $this->successResponse(null, 'Wishlist dihapus.');
    }

    public function contribute(StoreWishlistContributionRequest $request, int $id): JsonResponse
    {
        $contribution = $this->wishlistService->addContribution($request->user()->id, $id, $request->validated());

        return $this->createdResponse(new WishlistContributionResource($contribution), 'Kontribusi tabungan ditambahkan.');
    }
}
