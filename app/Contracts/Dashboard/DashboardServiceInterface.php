<?php

namespace App\Contracts\Dashboard;

interface DashboardServiceInterface
{
    public function getSummary(int $userId, ?int $periodId = null): array;
}
