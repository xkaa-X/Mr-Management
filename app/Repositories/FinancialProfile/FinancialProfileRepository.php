<?php

namespace App\Repositories\FinancialProfile;

use App\Contracts\FinancialProfile\FinancialProfileRepositoryInterface;
use App\Models\FinancialProfile;

class FinancialProfileRepository implements FinancialProfileRepositoryInterface
{
    public function findOrCreateForUser(int $userId): FinancialProfile
    {
        return FinancialProfile::firstOrCreate(
            ['user_id' => $userId],
            [
                'currency_code' => 'IDR',
                'payday_day' => 25,
                'default_monthly_income' => 0,
                'timezone' => 'Asia/Jakarta',
                'data_source_preference' => 'manual',
            ]
        );
    }

    public function updateForUser(int $userId, array $data): FinancialProfile
    {
        $profile = $this->findOrCreateForUser($userId);
        $profile->update($data);

        return $profile->fresh();
    }
}
