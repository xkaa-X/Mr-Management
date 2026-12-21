<?php

namespace App\Services\Wishlist;

use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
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
        private readonly BudgetCategoryRepositoryInterface $categoryRepository,
        private readonly TransactionServiceInterface $transactionService,
    ) {}

    public function listWishlists(int $userId): Collection
    {
        return $this->wishlistRepository->listForUser($userId);
    }

    public function createWishlist(int $userId, array $data): WishlistItem
    {
        $imagePath = null;
        $thumbnailPath = null;
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $imagePath = $this->storeWishlistImage($userId, $data['image']);
        }
        if (($data['thumbnail'] ?? null) instanceof UploadedFile) {
            $thumbnailPath = $this->storeWishlistImage($userId, $data['thumbnail'], 'thumbs');
        }

        $item = $this->wishlistRepository->create([
            'user_id' => $userId,
            'name' => $data['name'],
            'image_path' => $imagePath,
            'thumbnail_path' => $thumbnailPath,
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
        if (($data['thumbnail'] ?? null) instanceof UploadedFile) {
            if ($item->thumbnail_path) {
                Storage::disk('public')->delete($item->thumbnail_path);
            }
            $data['thumbnail_path'] = $this->storeWishlistImage($userId, $data['thumbnail'], 'thumbs');
        }
        unset($data['image'], $data['thumbnail']);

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
        if ($item->thumbnail_path) {
            Storage::disk('public')->delete($item->thumbnail_path);
        }
        $this->wishlistRepository->delete($item);
        $this->forgetDashboardCache($userId);
    }

    private function storeWishlistImage(int $userId, UploadedFile $file, string $subDir = ''): string
    {
        $ext = strtolower($file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString() . '.' . $ext;
        $dir = 'wishlists/' . $userId . ($subDir !== '' ? '/' . $subDir : '');

        return $file->storeAs($dir, $filename, 'public');
    }

    public function addContribution(int $userId, int $wishlistId, array $data): WishlistContribution
    {
        return DB::transaction(function () use ($userId, $wishlistId, $data): WishlistContribution {
            $item = $this->getWishlist($userId, $wishlistId);

            $accountId = null;
            if (! empty($data['financial_account_id'])) {
                $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
                if (! $account) {
                    throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
                }
                $accountId = $account->id;
            } else {
                $accountId = $this->accountRepository->listForUser($userId, true)->first()?->id;
            }

            $contributedAt = $data['contributed_at'] ?? now()->toDateString();

            $contribution = $this->wishlistRepository->addContribution([
                'user_id' => $userId,
                'wishlist_item_id' => $item->id,
                'financial_account_id' => $accountId,
                'amount' => (int) $data['amount'],
                'contributed_at' => $contributedAt,
                'source' => $data['source'] ?? 'earmark',
                'note' => $data['note'] ?? null,
            ]);

            if ($accountId !== null) {
                $savingsCategory = $this->categoryRepository
                    ->listAvailableForUser($userId)
                    ->firstWhere('kind', 'savings');

                $this->transactionService->createTransaction($userId, [
                    'financial_account_id' => $accountId,
                    'budget_category_id' => $savingsCategory?->id,
                    'type' => 'expense',
                    'source' => 'manual',
                    'status' => 'confirmed',
                    'amount' => (int) $data['amount'],
                    'description' => 'Tabungan Wishlist: ' . $item->name,
                    'notes' => $data['note'] ?? 'Kontribusi tabungan wishlist',
                    'transaction_at' => $contributedAt,
                ]);
            }

            $totalSaved = (int) $item->contributions()->sum('amount');
            if ($totalSaved >= $item->target_amount && $item->status === 'active') {
                $this->wishlistRepository->update($item, ['status' => 'completed']);
            }

            $this->forgetDashboardCache($userId);

            return $contribution;
        });
    }
}
