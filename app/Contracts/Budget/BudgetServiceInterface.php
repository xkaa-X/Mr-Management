<?php

namespace App\Contracts\Budget;

use App\Models\BudgetAllocation;
use App\Models\BudgetCategory;
use Illuminate\Database\Eloquent\Collection;

interface BudgetServiceInterface
{
    public function listCategories(int $userId): Collection;

    public function createCategory(int $userId, array $data): BudgetCategory;

    public function listAllocations(int $userId, ?int $periodId = null): array;

    public function createAllocation(int $userId, array $data): BudgetAllocation;

    public function updateAllocation(int $userId, int $allocationId, array $data): BudgetAllocation;

    public function deleteAllocation(int $userId, int $allocationId): void;

    public function simulate(int $userId, array $data): array;

    public function applySimulation(int $userId, array $data): array;
}
