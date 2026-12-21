<?php

namespace App\Services\Dashboard;

use App\Contracts\Budget\BudgetAllocationRepositoryInterface;
use App\Contracts\Dashboard\DashboardServiceInterface;
use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\RecurringExpense\RecurringExpenseRepositoryInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Contracts\Wishlist\WishlistRepositoryInterface;
use App\Models\FinancialAccount;
use App\Models\WishlistItem;
use App\Traits\Dashboard\CachesDashboardTrait;
use Illuminate\Support\Facades\Cache;

class DashboardService implements DashboardServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly FinancialPeriodServiceInterface $periodService,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly BudgetAllocationRepositoryInterface $allocationRepository,
        private readonly FinancialAccountRepositoryInterface $accountRepository,
        private readonly RecurringExpenseRepositoryInterface $recurringRepository,
        private readonly WishlistRepositoryInterface $wishlistRepository,
    ) {}

    public function getSummary(int $userId, ?int $periodId = null): array
    {
        $period = $periodId !== null
            ? $this->periodService->getPeriod($userId, $periodId)
            : $this->periodService->getOrCreateActivePeriod($userId);

        $cacheKey = $this->dashboardCacheKey($userId, $period->id);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($userId, $period): array {
            $transactions = $this->transactionRepository->listForPeriod($userId, $period->id)
                ->where('status', 'confirmed');

            $monthlyIncome = (int) $transactions->where('type', 'income')->sum('amount');
            $grossExpense = (int) $transactions->where('type', 'expense')->sum('amount');
            $refundTotal = (int) $transactions->where('type', 'refund')->sum('amount');
            $totalExpenses = max(0, $grossExpense - $refundTotal);

            $allocations = $this->allocationRepository->listForPeriod($userId, $period->id);
            $allocatedBudget = (int) $allocations->sum('planned_amount');
            $unallocatedIncome = $monthlyIncome - $allocatedBudget;

            $spendByCategory = [];
            foreach ($transactions as $tx) {
                if ($tx->budget_category_id === null) {
                    continue;
                }
                if ($tx->type === 'expense') {
                    $spendByCategory[$tx->budget_category_id] = ($spendByCategory[$tx->budget_category_id] ?? 0) + (int) $tx->amount;
                } elseif ($tx->type === 'refund') {
                    $spendByCategory[$tx->budget_category_id] = ($spendByCategory[$tx->budget_category_id] ?? 0) - (int) $tx->amount;
                }
            }

            $categoryBreakdown = $allocations->map(function ($alloc) use ($spendByCategory): array {
                $actual = max(0, (int) ($spendByCategory[$alloc->budget_category_id] ?? 0));
                $planned = (int) $alloc->planned_amount;

                return [
                    'category_id' => $alloc->budget_category_id,
                    'category_name' => $alloc->budgetCategory?->name,
                    'kind' => $alloc->budgetCategory?->kind,
                    'planned_amount' => $planned,
                    'actual_amount' => $actual,
                    'remaining_amount' => $planned - $actual,
                ];
            })->values();

            $remainingBudget = $allocatedBudget - $totalExpenses;

            $biggestExpense = null;
            if (! empty($spendByCategory)) {
                arsort($spendByCategory);
                $topCategoryId = (int) array_key_first($spendByCategory);
                $topAmount = max(0, (int) $spendByCategory[$topCategoryId]);
                $topAlloc = $allocations->firstWhere('budget_category_id', $topCategoryId);
                $topTx = $transactions->firstWhere('budget_category_id', $topCategoryId);
                $biggestExpense = [
                    'category_id' => $topCategoryId,
                    'category_name' => $topAlloc?->budgetCategory?->name ?? $topTx?->budgetCategory?->name,
                    'amount' => $topAmount,
                ];
            }

            $accounts = $this->accountRepository->listForUser($userId, true)->map(function (FinancialAccount $acc): array {
                return [
                    'id' => $acc->id,
                    'name' => $acc->name,
                    'type' => $acc->type,
                    'masked_number' => $acc->masked_number,
                    'balance' => $this->accountRepository->calculateBalance($acc),
                ];
            })->values();

            $upcomingBills = $this->recurringRepository->listScheduledForPeriod($userId, $period->id)
                ->whereIn('status', ['planned', 'overdue'])
                ->map(fn ($b): array => [
                    'id' => $b->id,
                    'title' => $b->recurringTemplate?->title,
                    'due_date' => $b->due_date->toDateString(),
                    'expected_amount' => (int) $b->expected_amount,
                    'status' => $b->status,
                ])
                ->values();

            $wishlists = $this->wishlistRepository->listForUser($userId)
                ->where('status', 'active')
                ->map(function (WishlistItem $item): array {
                    $saved = (int) ($item->saved_amount ?? 0);
                    $target = max(1, (int) $item->target_amount);
                    $progress = min(100.0, max(0.0, round(($saved / $target) * 100, 2)));

                    return [
                        'id' => $item->id,
                        'name' => $item->name,
                        'target_amount' => (int) $item->target_amount,
                        'saved_amount' => $saved,
                        'remaining_amount' => max(0, (int) $item->target_amount - $saved),
                        'progress_percent' => $progress,
                    ];
                })
                ->values();

            return [
                'period' => [
                    'id' => $period->id,
                    'label' => $period->label,
                    'start_date' => $period->start_date->toDateString(),
                    'end_date' => $period->end_date->toDateString(),
                    'status' => $period->status,
                ],
                'summary' => [
                    'monthly_income' => $monthlyIncome,
                    'total_expenses' => $totalExpenses,
                    'allocated_budget' => $allocatedBudget,
                    'unallocated_income' => $unallocatedIncome,
                    'remaining_budget' => $remainingBudget,
                    'total_balance' => (int) $accounts->sum('balance'),
                ],
                'biggest_expense' => $biggestExpense,
                'category_breakdown' => $categoryBreakdown,
                'upcoming_bills' => $upcomingBills,
                'accounts' => $accounts,
                'wishlists' => $wishlists,
            ];
        });
    }
}
