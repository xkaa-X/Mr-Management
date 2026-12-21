<?php

namespace App\Repositories\Budget;

use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Models\BudgetCategory;
use Illuminate\Database\Eloquent\Collection;

class BudgetCategoryRepository implements BudgetCategoryRepositoryInterface
{
    public function listAvailableForUser(int $userId): Collection
    {
        return BudgetCategory::query()
            ->where('is_active', true)
            ->where(function ($q) use ($userId) {
                $q->whereNull('user_id')->orWhere('user_id', $userId);
            })
            ->orderBy('kind')
            ->orderBy('name')
            ->get();
    }

    public function findAvailableForUser(int $userId, int $categoryId): ?BudgetCategory
    {
        return BudgetCategory::query()
            ->whereKey($categoryId)
            ->where('is_active', true)
            ->where(function ($q) use ($userId) {
                $q->whereNull('user_id')->orWhere('user_id', $userId);
            })
            ->first();
    }

    public function create(array $data): BudgetCategory
    {
        return BudgetCategory::create($data);
    }
}
