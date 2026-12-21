<?php

namespace Tests\Unit;

use App\Traits\FinancialPeriod\CalculatesPaydayPeriodTrait;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class CalculatesPaydayPeriodTest extends TestCase
{
    use CalculatesPaydayPeriodTrait;

    public function test_payday_31_handles_february_non_leap_year(): void
    {
        $range = $this->calculatePeriodRange(CarbonImmutable::parse('2025-02-15'), 31);

        $this->assertSame('2025-01-31', $range['start_date']);
        $this->assertSame('2025-02-27', $range['end_date']);
    }

    public function test_payday_31_handles_february_leap_year(): void
    {
        $range = $this->calculatePeriodRange(CarbonImmutable::parse('2024-02-15'), 31);

        $this->assertSame('2024-01-31', $range['start_date']);
        $this->assertSame('2024-02-28', $range['end_date']);
    }

    public function test_payday_25_normal_period(): void
    {
        $range = $this->calculatePeriodRange(CarbonImmutable::parse('2026-01-25'), 25);

        $this->assertSame('2026-01-25', $range['start_date']);
        $this->assertSame('2026-02-24', $range['end_date']);
    }
}
