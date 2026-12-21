<?php

namespace App\Contracts\FinancialProfile;

use App\Models\FinancialProfile;

interface FinancialProfileServiceInterface
{
    public function getProfile(int $userId): FinancialProfile;

    public function updateProfile(int $userId, array $data): FinancialProfile;
}
