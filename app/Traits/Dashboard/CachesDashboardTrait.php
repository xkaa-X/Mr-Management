<?php

namespace App\Traits\Dashboard;

use Illuminate\Support\Facades\Cache;

trait CachesDashboardTrait
{
    protected function dashboardCacheKey(int $userId, ?int $periodId = null): string
    {
        return sprintf('dashboard:user:%d:period:%s', $userId, $periodId ?? 'active');
    }

    protected function forgetDashboardCache(int $userId, ?int $periodId = null): void
    {
        Cache::forget($this->dashboardCacheKey($userId, null));
        if ($periodId !== null) {
            Cache::forget($this->dashboardCacheKey($userId, $periodId));
        }
    }
}
