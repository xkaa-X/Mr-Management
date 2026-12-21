<?php

namespace App\Contracts\FinancialProfile;

use App\Models\FinancialProfile;

interface FinancialProfileRepositoryInterface
{
    public function findOrCreateForUser(int $userId): FinancialProfile;

    public function updateForUser(int $userId, array $data): FinancialProfile;
}
