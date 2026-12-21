<?php

namespace App\Repositories\Budget;

use App\Contracts\Budget\BudgetAllocationRepositoryInterface;
use App\Models\BudgetAllocation;
use Illuminate\Database\Eloquent\Collection;

class BudgetAllocationRepository implements BudgetAllocationRepositoryInterface
{
    public function listForPeriod(int $userId, int $periodId): Collection
    {
        return BudgetAllocation::query()
            ->with('budgetCategory')
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->get();
    }

    public function findForUser(int $userId, int $allocationId): ?BudgetAllocation
    {
        return BudgetAllocation::query()
            ->with('budgetCategory')
            ->where('user_id', $userId)
            ->whereKey($allocationId)
            ->first();
    }

    public function findByPeriodAndCategory(int $userId, int $periodId, int $categoryId): ?BudgetAllocation
    {
        return BudgetAllocation::query()
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->where('budget_category_id', $categoryId)
            ->first();
    }

    public function sumPlannedForPeriod(int $userId, int $periodId, ?int $excludeAllocationId = null): int
    {
        return (int) BudgetAllocation::query()
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->when($excludeAllocationId !== null, fn ($q) => $q->where('id', '!=', $excludeAllocationId))
            ->sum('planned_amount');
    }

    public function create(array $data): BudgetAllocation
    {
        return BudgetAllocation::create($data)->load('budgetCategory');
    }

    public function update(BudgetAllocation $allocation, array $data): BudgetAllocation
    {
        $allocation->update($data);

        return $allocation->fresh('budgetCategory');
    }

    public function delete(BudgetAllocation $allocation): void
    {
        $allocation->delete();
    }
}
