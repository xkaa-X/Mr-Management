<?php

namespace Tests\Feature;

use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Models\FinancialAccount;
use App\Models\FinancialPeriod;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BudgetCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialPeriodRolloverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BudgetCategorySeeder::class);
    }

    public function test_period_rolls_over_automatically_at_payday_boundary_and_preserves_history(): void
    {
        CarbonImmutable::setTestNow('2026-12-10 10:00:00');
        $user = User::factory()->create();
        $service = app(FinancialPeriodServiceInterface::class);

        $periodNov = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame('2026-11-25', $periodNov->start_date->toDateString());
        $this->assertSame('2026-12-24', $periodNov->end_date->toDateString());

        $account = FinancialAccount::create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => 'bank',
            'opening_balance' => 1000000,
        ]);

        $oldTx = Transaction::create([
            'user_id' => $user->id,
            'financial_period_id' => $periodNov->id,
            'financial_account_id' => $account->id,
            'type' => 'expense',
            'source' => 'manual',
            'status' => 'confirmed',
            'amount' => 150000,
            'description' => 'Belanja November',
            'transaction_at' => '2026-12-10',
        ]);

        // Day before boundary (2026-12-24 23:00 WIB): still same active period
        CarbonImmutable::setTestNow('2026-12-24 23:00:00 Asia/Jakarta');
        $samePeriod = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame($periodNov->id, $samePeriod->id);

        // Exact payday boundary (2026-12-25 00:05 WIB): closes old period, creates new active period
        CarbonImmutable::setTestNow('2026-12-25 00:05:00 Asia/Jakarta');
        $periodDec = $service->getOrCreateActivePeriod($user->id);
        $this->assertNotSame($periodNov->id, $periodDec->id);
        $this->assertSame('2026-12-25', $periodDec->start_date->toDateString());
        $this->assertSame('2027-01-24', $periodDec->end_date->toDateString());
        $this->assertSame('active', $periodDec->status);

        $this->assertSame('closed', $periodNov->fresh()->status);
        $this->assertSame(1, FinancialPeriod::where('user_id', $user->id)->where('status', 'active')->count());
        $this->assertDatabaseHas('transactions', ['id' => $oldTx->id, 'financial_period_id' => $periodNov->id]);

        // After several months unused (2027-03-10): closes Dec period, creates Feb 25 - Mar 24 period
        CarbonImmutable::setTestNow('2027-03-10 12:00:00');
        $periodFeb = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame('2027-02-25', $periodFeb->start_date->toDateString());
        $this->assertSame('2027-03-24', $periodFeb->end_date->toDateString());
        $this->assertSame('closed', $periodDec->fresh()->status);
        $this->assertSame(1, FinancialPeriod::where('user_id', $user->id)->where('status', 'active')->count());

        CarbonImmutable::setTestNow();
    }

    public function test_payday_31_rolls_over_correctly_in_february_non_leap_and_leap_year(): void
    {
        $user = User::factory()->create();
        $user->financialProfile()->create([
            'currency_code' => 'IDR',
            'payday_day' => 31,
            'default_monthly_income' => 0,
            'timezone' => 'Asia/Jakarta',
        ]);

        $service = app(FinancialPeriodServiceInterface::class);

        // Non-leap year Feb 2027 (28 days)
        CarbonImmutable::setTestNow('2027-02-15 10:00:00');
        $p1 = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame('2027-01-31', $p1->start_date->toDateString());
        $this->assertSame('2027-02-27', $p1->end_date->toDateString());

        CarbonImmutable::setTestNow('2027-02-28 08:00:00');
        $p2 = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame('2027-02-28', $p2->start_date->toDateString());
        $this->assertSame('2027-03-30', $p2->end_date->toDateString());

        // Leap year Feb 2028 (29 days)
        CarbonImmutable::setTestNow('2028-02-29 08:00:00');
        $p3 = $service->getOrCreateActivePeriod($user->id);
        $this->assertSame('2028-02-29', $p3->start_date->toDateString());
        $this->assertSame('2028-03-30', $p3->end_date->toDateString());

        CarbonImmutable::setTestNow();
    }
}
