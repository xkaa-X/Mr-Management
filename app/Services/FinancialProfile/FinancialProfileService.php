<?php

namespace App\Services\FinancialProfile;

use App\Contracts\FinancialProfile\FinancialProfileRepositoryInterface;
use App\Contracts\FinancialProfile\FinancialProfileServiceInterface;
use App\Models\FinancialProfile;

class FinancialProfileService implements FinancialProfileServiceInterface
{
    public function __construct(
        private readonly FinancialProfileRepositoryInterface $profileRepository,
    ) {}

    public function getProfile(int $userId): FinancialProfile
    {
        return $this->profileRepository->findOrCreateForUser($userId);
    }

    public function updateProfile(int $userId, array $data): FinancialProfile
    {
        return $this->profileRepository->updateForUser($userId, $data);
    }
}
