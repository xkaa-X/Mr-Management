<?php

namespace App\Contracts\Budget;

use App\Models\BudgetAllocation;
use Illuminate\Database\Eloquent\Collection;

interface BudgetAllocationRepositoryInterface
{
    public function listForPeriod(int $userId, int $periodId): Collection;

    public function findForUser(int $userId, int $allocationId): ?BudgetAllocation;

    public function findByPeriodAndCategory(int $userId, int $periodId, int $categoryId): ?BudgetAllocation;

    public function sumPlannedForPeriod(int $userId, int $periodId, ?int $excludeAllocationId = null): int;

    public function create(array $data): BudgetAllocation;

    public function update(BudgetAllocation $allocation, array $data): BudgetAllocation;

    public function delete(BudgetAllocation $allocation): void;
}
