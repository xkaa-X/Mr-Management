<?php

namespace App\Contracts\FinancialPeriod;

use App\Models\FinancialPeriod;
use Illuminate\Database\Eloquent\Collection;

interface FinancialPeriodRepositoryInterface
{
    public function listForUser(int $userId): Collection;

    public function findForUser(int $userId, int $periodId): ?FinancialPeriod;

    public function findActiveForUser(int $userId): ?FinancialPeriod;

    public function findByDateRange(int $userId, string $startDate, string $endDate): ?FinancialPeriod;

    public function findContainingDate(int $userId, string $date): ?FinancialPeriod;

    public function create(array $data): FinancialPeriod;

    public function update(FinancialPeriod $period, array $data): FinancialPeriod;
}
