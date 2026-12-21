<?php

namespace App\Services\Budget;

use App\Contracts\Budget\BudgetAllocationRepositoryInterface;
use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Contracts\Budget\BudgetServiceInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Models\BudgetAllocation;
use App\Models\BudgetCategory;
use App\Traits\Dashboard\CachesDashboardTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BudgetService implements BudgetServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly BudgetCategoryRepositoryInterface $categoryRepository,
        private readonly BudgetAllocationRepositoryInterface $allocationRepository,
        private readonly FinancialPeriodRepositoryInterface $periodRepository,
        private readonly FinancialPeriodServiceInterface $periodService,
        private readonly TransactionRepositoryInterface $transactionRepository,
    ) {}

    public function listCategories(int $userId): Collection
    {
        return $this->categoryRepository->listAvailableForUser($userId);
    }

    public function createCategory(int $userId, array $data): BudgetCategory
    {
        return $this->categoryRepository->create([
            'user_id' => $userId,
            'name' => $data['name'],
            'kind' => $data['kind'],
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'is_active' => true,
        ]);
    }

    public function listAllocations(int $userId, ?int $periodId = null): array
    {
        $period = $periodId !== null
            ? $this->periodService->getPeriod($userId, $periodId)
            : $this->periodService->getOrCreateActivePeriod($userId);

        $allocations = $this->allocationRepository->listForPeriod($userId, $period->id);
        $totalIncome = $this->transactionRepository->sumConfirmedIncomeForPeriod($userId, $period->id);
        $totalAllocated = (int) $allocations->sum('planned_amount');

        return [
            'period' => $period,
            'total_income' => $totalIncome,
            'total_allocated' => $totalAllocated,
            'unallocated_income' => $totalIncome - $totalAllocated,
            'allocations' => $allocations,
        ];
    }

    public function createAllocation(int $userId, array $data): BudgetAllocation
    {
        return DB::transaction(function () use ($userId, $data): BudgetAllocation {
            $period = isset($data['financial_period_id'])
                ? $this->periodService->getPeriod($userId, (int) $data['financial_period_id'])
                : $this->periodService->getOrCreateActivePeriod($userId);

            $category = $this->categoryRepository->findAvailableForUser($userId, (int) $data['budget_category_id']);
            if (! $category) {
                throw new NotFoundHttpException('Kategori anggaran tidak ditemukan.');
            }

            $existing = $this->allocationRepository->findByPeriodAndCategory($userId, $period->id, $category->id);
            $newPlanned = (int) $data['planned_amount'];

            $this->ensureAllocationWithinIncome(
                $userId,
                $period->id,
                $newPlanned,
                $existing?->id
            );

            if ($existing) {
                $allocation = $this->allocationRepository->update($existing, [
                    'planned_amount' => $newPlanned,
                    'notes' => $data['notes'] ?? $existing->notes,
                ]);
            } else {
                $allocation = $this->allocationRepository->create([
                    'user_id' => $userId,
                    'financial_period_id' => $period->id,
                    'budget_category_id' => $category->id,
                    'planned_amount' => $newPlanned,
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            $this->forgetDashboardCache($userId, $period->id);

            return $allocation;
        });
    }

    public function updateAllocation(int $userId, int $allocationId, array $data): BudgetAllocation
    {
        return DB::transaction(function () use ($userId, $allocationId, $data): BudgetAllocation {
            $allocation = $this->allocationRepository->findForUser($userId, $allocationId);
            if (! $allocation) {
                throw new NotFoundHttpException('Alokasi anggaran tidak ditemukan.');
            }

            if (array_key_exists('planned_amount', $data)) {
                $this->ensureAllocationWithinIncome(
                    $userId,
                    $allocation->financial_period_id,
                    (int) $data['planned_amount'],
                    $allocation->id
                );
            }

            $updated = $this->allocationRepository->update($allocation, $data);
            $this->forgetDashboardCache($userId, $allocation->financial_period_id);

            return $updated;
        });
    }

    public function deleteAllocation(int $userId, int $allocationId): void
    {
        $allocation = $this->allocationRepository->findForUser($userId, $allocationId);
        if (! $allocation) {
            throw new NotFoundHttpException('Alokasi anggaran tidak ditemukan.');
        }

        $periodId = $allocation->financial_period_id;
        $this->allocationRepository->delete($allocation);
        $this->forgetDashboardCache($userId, $periodId);
    }

    public function simulate(int $userId, array $data): array
    {
        $simulatedIncome = (int) $data['simulated_income'];
        $items = $data['allocations'] ?? [];
        $totalAllocated = 0;

        foreach ($items as $item) {
            $totalAllocated += (int) $item['planned_amount'];
        }

        $unallocated = $simulatedIncome - $totalAllocated;

        return [
            'simulated_income' => $simulatedIncome,
            'total_allocated' => $totalAllocated,
            'unallocated_income' => $unallocated,
            'is_valid' => $totalAllocated <= $simulatedIncome,
            'items' => $items,
        ];
    }

    public function applySimulation(int $userId, array $data): array
    {
        return DB::transaction(function () use ($userId, $data): array {
            $period = isset($data['financial_period_id'])
                ? $this->periodService->getPeriod($userId, (int) $data['financial_period_id'])
                : $this->periodService->getOrCreateActivePeriod($userId);

            $totalIncome = $this->transactionRepository->sumConfirmedIncomeForPeriod($userId, $period->id);
            $requestedTotal = 0;
            foreach ($data['allocations'] as $item) {
                $requestedTotal += (int) $item['planned_amount'];
            }

            if ($requestedTotal > $totalIncome) {
                throw ValidationException::withMessages([
                    'allocations' => ['Total alokasi (' . $requestedTotal . ') melebihi pendapatan aktual periode (' . $totalIncome . ').'],
                ]);
            }

            $saved = [];
            foreach ($data['allocations'] as $item) {
                $category = $this->categoryRepository->findAvailableForUser($userId, (int) $item['budget_category_id']);
                if (! $category) {
                    throw new NotFoundHttpException('Kategori anggaran tidak ditemukan.');
                }

                $existing = $this->allocationRepository->findByPeriodAndCategory($userId, $period->id, $category->id);
                if ($existing) {
                    $saved[] = $this->allocationRepository->update($existing, [
                        'planned_amount' => (int) $item['planned_amount'],
                        'notes' => $item['notes'] ?? $existing->notes,
                    ]);
                } else {
                    $saved[] = $this->allocationRepository->create([
                        'user_id' => $userId,
                        'financial_period_id' => $period->id,
                        'budget_category_id' => $category->id,
                        'planned_amount' => (int) $item['planned_amount'],
                        'notes' => $item['notes'] ?? null,
                    ]);
                }
            }

            $this->forgetDashboardCache($userId, $period->id);

            return [
                'period_id' => $period->id,
                'total_income' => $totalIncome,
                'total_allocated' => $requestedTotal,
                'unallocated_income' => $totalIncome - $requestedTotal,
                'allocations' => $saved,
            ];
        });
    }

    private function ensureAllocationWithinIncome(
        int $userId,
        int $periodId,
        int $newAmount,
        ?int $excludeAllocationId = null
    ): void {
        $totalIncome = $this->transactionRepository->sumConfirmedIncomeForPeriod($userId, $periodId);
        $otherAllocated = $this->allocationRepository->sumPlannedForPeriod($userId, $periodId, $excludeAllocationId);

        if (($otherAllocated + $newAmount) > $totalIncome) {
            throw ValidationException::withMessages([
                'planned_amount' => [
                    'Total alokasi melebihi pendapatan aktual periode (Pendapatan: ' . $totalIncome . ', Terpakai: ' . $otherAllocated . ').',
                ],
            ]);
        }
    }
}
