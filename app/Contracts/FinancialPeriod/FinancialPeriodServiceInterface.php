<?php

namespace App\Contracts\FinancialPeriod;

use App\Models\FinancialPeriod;
use Illuminate\Database\Eloquent\Collection;

interface FinancialPeriodServiceInterface
{
    public function listPeriods(int $userId): Collection;

    public function getOrCreateActivePeriod(int $userId): FinancialPeriod;

    public function createPeriod(int $userId, array $data): FinancialPeriod;

    public function getPeriod(int $userId, int $periodId): FinancialPeriod;

    public function closePeriod(int $userId, int $periodId): FinancialPeriod;
}
