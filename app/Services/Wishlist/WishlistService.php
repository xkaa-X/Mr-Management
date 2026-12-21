<?php

namespace App\Services\Wishlist;

use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\Wishlist\WishlistRepositoryInterface;
use App\Contracts\Wishlist\WishlistServiceInterface;
use App\Models\WishlistContribution;
use App\Models\WishlistItem;
use App\Traits\Dashboard\CachesDashboardTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WishlistService implements WishlistServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly WishlistRepositoryInterface $wishlistRepository,
        private readonly FinancialAccountRepositoryInterface $accountRepository,
    ) {}

    public function listWishlists(int $userId): Collection
    {
        return $this->wishlistRepository->listForUser($userId);
    }

    public function createWishlist(int $userId, array $data): WishlistItem
    {
        $imagePath = null;
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $imagePath = $this->storeWishlistImage($userId, $data['image']);
        }

        $item = $this->wishlistRepository->create([
            'user_id' => $userId,
            'name' => $data['name'],
            'image_path' => $imagePath,
            'icon' => $data['icon'] ?? null,
            'target_amount' => (int) $data['target_amount'],
            'target_date' => $data['target_date'] ?? null,
            'status' => 'active',
        ]);

        $item->setAttribute('saved_amount', 0);
        $this->forgetDashboardCache($userId);

        return $item;
    }

    public function getWishlist(int $userId, int $wishlistId): WishlistItem
    {
        $item = $this->wishlistRepository->findForUser($userId, $wishlistId);
        if (! $item) {
            throw new NotFoundHttpException('Item wishlist tidak ditemukan.');
        }

        return $item;
    }

    public function updateWishlist(int $userId, int $wishlistId, array $data): WishlistItem
    {
        $item = $this->getWishlist($userId, $wishlistId);

        if (($data['image'] ?? null) instanceof UploadedFile) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $data['image_path'] = $this->storeWishlistImage($userId, $data['image']);
        }
        unset($data['image']);

        $updated = $this->wishlistRepository->update($item, $data);
        $this->forgetDashboardCache($userId);

        return $updated;
    }

    public function deleteWishlist(int $userId, int $wishlistId): void
    {
        $item = $this->getWishlist($userId, $wishlistId);
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }
        $this->wishlistRepository->delete($item);
        $this->forgetDashboardCache($userId);
    }

    private function storeWishlistImage(int $userId, UploadedFile $file): string
    {
        $ext = strtolower($file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString() . '.' . $ext;

        return $file->storeAs('wishlists/' . $userId, $filename, 'public');
    }

    public function addContribution(int $userId, int $wishlistId, array $data): WishlistContribution
    {
        return DB::transaction(function () use ($userId, $wishlistId, $data): WishlistContribution {
            $item = $this->getWishlist($userId, $wishlistId);

            if (! empty($data['financial_account_id'])) {
                $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
                if (! $account) {
                    throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
                }
            }

            $contribution = $this->wishlistRepository->addContribution([
                'user_id' => $userId,
                'wishlist_item_id' => $item->id,
                'financial_account_id' => $data['financial_account_id'] ?? null,
                'amount' => (int) $data['amount'],
                'contributed_at' => $data['contributed_at'] ?? now()->toDateString(),
                'source' => $data['source'] ?? 'earmark',
                'note' => $data['note'] ?? null,
            ]);

            $totalSaved = (int) $item->contributions()->sum('amount');
            if ($totalSaved >= $item->target_amount && $item->status === 'active') {
                $this->wishlistRepository->update($item, ['status' => 'completed']);
            }

            $this->forgetDashboardCache($userId);

            return $contribution;
        });
    }
}
