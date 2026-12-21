<?php

namespace App\Services\FinancialPeriod;

use App\Contracts\FinancialPeriod\FinancialPeriodRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\FinancialProfile\FinancialProfileRepositoryInterface;
use App\Models\FinancialPeriod;
use App\Traits\Dashboard\CachesDashboardTrait;
use App\Traits\FinancialPeriod\CalculatesPaydayPeriodTrait;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FinancialPeriodService implements FinancialPeriodServiceInterface
{
    use CachesDashboardTrait;
    use CalculatesPaydayPeriodTrait;

    public function __construct(
        private readonly FinancialPeriodRepositoryInterface $periodRepository,
        private readonly FinancialProfileRepositoryInterface $profileRepository,
    ) {}

    public function listPeriods(int $userId): Collection
    {
        return $this->periodRepository->listForUser($userId);
    }

    public function getOrCreateActivePeriod(int $userId): FinancialPeriod
    {
        $profile = $this->profileRepository->findOrCreateForUser($userId);
        $now = CarbonImmutable::now($profile->timezone ?: 'Asia/Jakarta')->startOfDay();
        $todayStr = $now->toDateString();

        $active = $this->periodRepository->findActiveForUser($userId);
        if ($active && $todayStr >= $active->start_date->toDateString() && $todayStr <= $active->end_date->toDateString()) {
            return $active;
        }

        return DB::transaction(function () use ($userId, $profile, $now, $todayStr): FinancialPeriod {
            $currentActive = $this->periodRepository->findActiveForUser($userId);
            if ($currentActive) {
                if ($todayStr >= $currentActive->start_date->toDateString() && $todayStr <= $currentActive->end_date->toDateString()) {
                    return $currentActive;
                }
                $this->periodRepository->update($currentActive, ['status' => 'closed']);
            }

            $range = $this->calculatePeriodRange($now, $profile->payday_day);
            $existing = $this->periodRepository->findByDateRange($userId, $range['start_date'], $range['end_date']);
            if ($existing) {
                $reactivated = $this->periodRepository->update($existing, ['status' => 'active']);
                $this->forgetDashboardCache($userId, $reactivated->id);

                return $reactivated;
            }

            try {
                $created = $this->periodRepository->create([
                    'user_id' => $userId,
                    'label' => $range['label'],
                    'start_date' => $range['start_date'],
                    'end_date' => $range['end_date'],
                    'status' => 'active',
                ]);
            } catch (UniqueConstraintViolationException) {
                $existing = $this->periodRepository->findByDateRange($userId, $range['start_date'], $range['end_date']);
                if (! $existing) {
                    throw new NotFoundHttpException('Periode keuangan tidak dapat dibuat.');
                }
                $created = $this->periodRepository->update($existing, ['status' => 'active']);
            }

            $this->forgetDashboardCache($userId, $created->id);

            return $created;
        });
    }

    public function createPeriod(int $userId, array $data): FinancialPeriod
    {
        return DB::transaction(function () use ($userId, $data): FinancialPeriod {
            $profile = $this->profileRepository->findOrCreateForUser($userId);

            if (isset($data['start_date'], $data['end_date'])) {
                $startDate = CarbonImmutable::parse($data['start_date'])->toDateString();
                $endDate = CarbonImmutable::parse($data['end_date'])->toDateString();
                $label = $data['label'] ?? (CarbonImmutable::parse($startDate)->translatedFormat('d M Y') . ' - ' . CarbonImmutable::parse($endDate)->translatedFormat('d M Y'));
            } else {
                $refDate = isset($data['reference_date'])
                    ? CarbonImmutable::parse($data['reference_date'])
                    : CarbonImmutable::now($profile->timezone ?: 'Asia/Jakarta');
                $payday = (int) ($data['payday_day'] ?? $profile->payday_day);
                $range = $this->calculatePeriodRange($refDate, $payday);
                $startDate = $range['start_date'];
                $endDate = $range['end_date'];
                $label = $data['label'] ?? $range['label'];
            }

            $duplicate = $this->periodRepository->findByDateRange($userId, $startDate, $endDate);
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'start_date' => ['Periode keuangan dengan rentang tanggal ini sudah ada.'],
                ]);
            }

            $setAsActive = (bool) ($data['set_active'] ?? true);
            if ($setAsActive) {
                $currentActive = $this->periodRepository->findActiveForUser($userId);
                if ($currentActive) {
                    $this->periodRepository->update($currentActive, ['status' => 'closed']);
                }
            }

            $period = $this->periodRepository->create([
                'user_id' => $userId,
                'label' => $label,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $setAsActive ? 'active' : 'closed',
            ]);

            $this->forgetDashboardCache($userId, $period->id);

            return $period;
        });
    }

    public function getPeriod(int $userId, int $periodId): FinancialPeriod
    {
        $period = $this->periodRepository->findForUser($userId, $periodId);
        if (! $period) {
            throw new NotFoundHttpException('Periode keuangan tidak ditemukan.');
        }

        return $period;
    }

    public function closePeriod(int $userId, int $periodId): FinancialPeriod
    {
        $period = $this->getPeriod($userId, $periodId);
        $updated = $this->periodRepository->update($period, ['status' => 'closed']);
        $this->forgetDashboardCache($userId, $period->id);

        return $updated;
    }
}
