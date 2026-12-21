<?php

namespace App\Contracts\Budget;

use App\Models\BudgetCategory;
use Illuminate\Database\Eloquent\Collection;

interface BudgetCategoryRepositoryInterface
{
    public function listAvailableForUser(int $userId): Collection;

    public function findAvailableForUser(int $userId, int $categoryId): ?BudgetCategory;

    public function create(array $data): BudgetCategory;
}
