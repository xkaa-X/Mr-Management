<?php

namespace App\Repositories\FinancialPeriod;

use App\Contracts\FinancialPeriod\FinancialPeriodRepositoryInterface;
use App\Models\FinancialPeriod;
use Illuminate\Database\Eloquent\Collection;

class FinancialPeriodRepository implements FinancialPeriodRepositoryInterface
{
    public function listForUser(int $userId): Collection
    {
        return FinancialPeriod::query()
            ->where('user_id', $userId)
            ->orderByDesc('start_date')
            ->get();
    }

    public function findForUser(int $userId, int $periodId): ?FinancialPeriod
    {
        return FinancialPeriod::query()
            ->where('user_id', $userId)
            ->whereKey($periodId)
            ->first();
    }

    public function findActiveForUser(int $userId): ?FinancialPeriod
    {
        return FinancialPeriod::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->orderByDesc('start_date')
            ->first();
    }

    public function findByDateRange(int $userId, string $startDate, string $endDate): ?FinancialPeriod
    {
        return FinancialPeriod::query()
            ->where('user_id', $userId)
            ->whereDate('start_date', $startDate)
            ->whereDate('end_date', $endDate)
            ->first();
    }

    public function findContainingDate(int $userId, string $date): ?FinancialPeriod
    {
        return FinancialPeriod::query()
            ->where('user_id', $userId)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();
    }

    public function create(array $data): FinancialPeriod
    {
        return FinancialPeriod::create($data);
    }

    public function update(FinancialPeriod $period, array $data): FinancialPeriod
    {
        $period->update($data);

        return $period->fresh();
    }
}
