<?php

namespace App\Traits\FinancialPeriod;

use Carbon\CarbonImmutable;

trait CalculatesPaydayPeriodTrait
{
    /**
     * Calculate [start_date, end_date, label] for a reference date and payday (1..31).
     * Short months (e.g., Feb with payday 29/30/31) clamp to the last day of that month.
     *
     * @return array{start_date: string, end_date: string, label: string}
     */
    protected function calculatePeriodRange(CarbonImmutable $referenceDate, int $paydayDay): array
    {
        $clampedPayday = max(1, min(31, $paydayDay));

        $currentMonthPayday = $this->resolvePaydayInMonth($referenceDate->year, $referenceDate->month, $clampedPayday, $referenceDate->timezone);

        if ($referenceDate->lt($currentMonthPayday)) {
            $prevMonth = $referenceDate->subMonthNoOverflow();
            $start = $this->resolvePaydayInMonth($prevMonth->year, $prevMonth->month, $clampedPayday, $referenceDate->timezone);
            $nextStart = $currentMonthPayday;
        } else {
            $start = $currentMonthPayday;
            $nextMonth = $start->addMonthNoOverflow();
            $nextStart = $this->resolvePaydayInMonth($nextMonth->year, $nextMonth->month, $clampedPayday, $referenceDate->timezone);
        }

        $end = $nextStart->subDay();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'label' => $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y'),
        ];
    }

    private function resolvePaydayInMonth(int $year, int $month, int $paydayDay, mixed $timezone = null): CarbonImmutable
    {
        $firstOfMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);
        $day = min($paydayDay, $firstOfMonth->daysInMonth);

        return $firstOfMonth->day($day);
    }
}
