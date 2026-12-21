<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\User;
use Database\Seeders\BudgetCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AllEndpointsSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BudgetCategorySeeder::class);
    }

    public function test_all_52_api_endpoints_work_and_return_consistent_responses(): void
    {
        // 1. POST /api/register
        $reg = $this->postJson('/api/register', [
            'name' => 'Smoke Tester',
            'email' => 'smoke@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'payday_day' => 25,
        ])->assertStatus(201)->assertJsonPath('success', true);

        $token = $reg->json('data.token');
        $headers = ['Authorization' => 'Bearer ' . $token];

        // 2. POST /api/login
        $login = $this->postJson('/api/login', [
            'email' => 'smoke@example.com',
            'password' => 'StrongPass123',
        ])->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($login->json('data.token'));

        // 3. GET /api/user
        $this->withHeaders($headers)->getJson('/api/user')
            ->assertStatus(200)->assertJsonPath('success', true);

        // 4. GET & PATCH /api/financial-profile
        $this->withHeaders($headers)->getJson('/api/financial-profile')
            ->assertStatus(200)->assertJsonPath('data.payday_day', 25);

        $this->withHeaders($headers)->patchJson('/api/financial-profile', [
            'payday_day' => 28,
            'default_monthly_income' => 10000000,
        ])->assertStatus(200)->assertJsonPath('data.payday_day', 28);

        // 5. Financial Periods (index, active, store, show, close)
        $this->withHeaders($headers)->getJson('/api/financial-periods')
            ->assertStatus(200)->assertJsonPath('success', true);

        $activePeriod = $this->withHeaders($headers)->getJson('/api/financial-periods/active')
            ->assertStatus(200)->assertJsonPath('success', true);
        $activePeriodId = $activePeriod->json('data.id');

        $newPeriod = $this->withHeaders($headers)->postJson('/api/financial-periods', [
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-28',
            'label' => 'Februari 2027',
            'set_active' => false,
        ])->assertStatus(201)->assertJsonPath('data.label', 'Februari 2027');
        $newPeriodId = $newPeriod->json('data.id');

        $this->withHeaders($headers)->getJson('/api/financial-periods/' . $newPeriodId)
            ->assertStatus(200)->assertJsonPath('data.id', $newPeriodId);

        $this->withHeaders($headers)->postJson('/api/financial-periods/' . $newPeriodId . '/close')
            ->assertStatus(200)->assertJsonPath('data.status', 'closed');

        // 6. Financial Accounts (index, store, show, update, destroy)
        $acc1 = $this->withHeaders($headers)->postJson('/api/accounts', [
            'name' => 'BCA Utama',
            'type' => 'bank',
            'masked_number' => '11223344',
            'opening_balance' => 5000000,
        ])->assertStatus(201)->assertJsonPath('data.masked_number', '****3344');
        $acc1Id = $acc1->json('data.id');

        $acc2 = $this->withHeaders($headers)->postJson('/api/accounts', [
            'name' => 'Dompet Tunai',
            'type' => 'cash',
            'opening_balance' => 100000,
        ])->assertStatus(201);
        $acc2Id = $acc2->json('data.id');

        $this->withHeaders($headers)->getJson('/api/accounts')
            ->assertStatus(200)->assertJsonCount(2, 'data');

        $this->withHeaders($headers)->getJson('/api/accounts/' . $acc1Id)
            ->assertStatus(200)->assertJsonPath('data.current_balance', 5000000);

        $this->withHeaders($headers)->patchJson('/api/accounts/' . $acc2Id, [
            'name' => 'Dompet Harian',
        ])->assertStatus(200)->assertJsonPath('data.name', 'Dompet Harian');

        // 7. Budget Categories, Allocations & Simulator
        $this->withHeaders($headers)->getJson('/api/budget-categories')
            ->assertStatus(200)->assertJsonPath('success', true);

        $customCat = $this->withHeaders($headers)->postJson('/api/budget-categories', [
            'name' => 'Kesehatan',
            'kind' => 'needs',
        ])->assertStatus(201)->assertJsonPath('data.is_preset', false);
        $customCatId = $customCat->json('data.id');

        // Record income so we can allocate budget
        $this->withHeaders($headers)->postJson('/api/transactions', [
            'financial_period_id' => $activePeriodId,
            'financial_account_id' => $acc1Id,
            'type' => 'income',
            'amount' => 10000000,
            'description' => 'Gaji Utama',
            'transaction_at' => now()->toDateString(),
        ])->assertStatus(201);

        $alloc = $this->withHeaders($headers)->postJson('/api/budget-allocations', [
            'financial_period_id' => $activePeriodId,
            'budget_category_id' => $customCatId,
            'planned_amount' => 2000000,
        ])->assertStatus(201);
        $allocId = $alloc->json('data.id');

        $this->withHeaders($headers)->getJson('/api/budget-allocations?period_id=' . $activePeriodId)
            ->assertStatus(200)->assertJsonPath('data.total_allocated', 2000000);

        $this->withHeaders($headers)->patchJson('/api/budget-allocations/' . $allocId, [
            'planned_amount' => 2500000,
        ])->assertStatus(200)->assertJsonPath('data.planned_amount', 2500000);

        $this->withHeaders($headers)->postJson('/api/budget-simulator/simulate', [
            'simulated_income' => 10000000,
            'allocations' => [
                ['budget_category_id' => $customCatId, 'planned_amount' => 3000000],
            ],
        ])->assertStatus(200)->assertJsonPath('data.is_valid', true)->assertJsonPath('data.unallocated_income', 7000000);

        $this->withHeaders($headers)->postJson('/api/budget-simulator/apply', [
            'confirmed' => true,
            'financial_period_id' => $activePeriodId,
            'allocations' => [
                ['budget_category_id' => $customCatId, 'planned_amount' => 3000000],
            ],
        ])->assertStatus(200)->assertJsonPath('data.total_allocated', 3000000);

        $this->withHeaders($headers)->deleteJson('/api/budget-allocations/' . $allocId)
            ->assertStatus(200);

        // 8. Transactions (index, store, show, update, destroy)
        $tx = $this->withHeaders($headers)->postJson('/api/transactions', [
            'financial_period_id' => $activePeriodId,
            'financial_account_id' => $acc1Id,
            'budget_category_id' => $customCatId,
            'type' => 'expense',
            'amount' => 120000,
            'description' => 'Beli Vitamin',
            'transaction_at' => now()->toDateString(),
        ])->assertStatus(201);
        $txId = $tx->json('data.id');

        $this->withHeaders($headers)->getJson('/api/transactions?type=expense&search=Vitamin')
            ->assertStatus(200)->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->getJson('/api/transactions/' . $txId)
            ->assertStatus(200)->assertJsonPath('data.amount', 120000);

        $this->withHeaders($headers)->patchJson('/api/transactions/' . $txId, [
            'amount' => 125000,
        ])->assertStatus(200)->assertJsonPath('data.amount', 125000);

        // 9. Recurring Expenses & Scheduled Bills
        $tpl = $this->withHeaders($headers)->postJson('/api/recurring-expenses', [
            'budget_category_id' => $customCatId,
            'financial_account_id' => $acc1Id,
            'title' => 'BPJS Kesehatan',
            'amount' => 150000,
            'due_day' => now()->day,
            'frequency' => 'monthly',
        ])->assertStatus(201);
        $tplId = $tpl->json('data.id');

        $this->withHeaders($headers)->getJson('/api/recurring-expenses')
            ->assertStatus(200)->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->patchJson('/api/recurring-expenses/' . $tplId, [
            'amount' => 160000,
        ])->assertStatus(200)->assertJsonPath('data.amount', 160000);

        $this->withHeaders($headers)->postJson('/api/scheduled-expenses/generate', [
            'period_id' => $activePeriodId,
        ])->assertStatus(200);

        $schedRes = $this->withHeaders($headers)->getJson('/api/scheduled-expenses?period_id=' . $activePeriodId)
            ->assertStatus(200);
        $schedId = $schedRes->json('data.0.id');

        $this->withHeaders($headers)->postJson('/api/scheduled-expenses/' . $schedId . '/cancel')
            ->assertStatus(200)->assertJsonPath('data.status', 'cancelled');

        $this->withHeaders($headers)->deleteJson('/api/recurring-expenses/' . $tplId)
            ->assertStatus(200);

        // 10. Wishlists
        $wish = $this->withHeaders($headers)->postJson('/api/wishlists', [
            'name' => 'Sepeda Lipat',
            'target_amount' => 4000000,
        ])->assertStatus(201);
        $wishId = $wish->json('data.id');

        $this->withHeaders($headers)->getJson('/api/wishlists')
            ->assertStatus(200)->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->patchJson('/api/wishlists/' . $wishId, [
            'target_amount' => 5000000,
        ])->assertStatus(200)->assertJsonPath('data.target_amount', 5000000);

        $this->withHeaders($headers)->postJson('/api/wishlists/' . $wishId . '/contributions', [
            'amount' => 1000000,
            'source' => 'earmark',
        ])->assertStatus(201);

        $this->withHeaders($headers)->getJson('/api/wishlists/' . $wishId)
            ->assertStatus(200)->assertJsonPath('data.progress_percent', 20);

        $this->withHeaders($headers)->deleteJson('/api/wishlists/' . $wishId)
            ->assertStatus(200);

        // 11. Dashboard & Calendar
        $this->withHeaders($headers)->getJson('/api/dashboard?period_id=' . $activePeriodId)
            ->assertStatus(200)
            ->assertJsonPath('data.summary.monthly_income', 10000000)
            ->assertJsonPath('data.summary.total_expenses', 1125000);

        $this->withHeaders($headers)->getJson('/api/calendar?period_id=' . $activePeriodId)
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['period_id', 'start_date', 'end_date', 'events']]);

        // 12. CSV Preview, Import & Wallet Connections
        $csv = "date,description,amount,type\n" . now()->toDateString() . ",Parkir,5000,expense\n";
        $this->withHeaders($headers)->postJson('/api/imports/csv/preview', [
            'file' => UploadedFile::fake()->createWithContent('preview.csv', $csv),
        ])->assertStatus(200)->assertJsonPath('data.valid_count', 1);

        $batch = $this->withHeaders($headers)->postJson('/api/imports/csv', [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
            'financial_account_id' => $acc1Id,
        ])->assertStatus(201);

        $this->withHeaders($headers)->getJson('/api/imports/' . $batch->json('data.id'))
            ->assertStatus(200)->assertJsonPath('data.status', 'completed');

        $conn = $this->withHeaders($headers)->postJson('/api/wallet-connections', [
            'financial_account_id' => $acc1Id,
            'provider' => 'mock_wallet',
            'external_account_ref' => 'SMOKE-WALLET-1',
        ])->assertStatus(201);
        $connId = $conn->json('data.id');

        $this->withHeaders($headers)->getJson('/api/wallet-connections')
            ->assertStatus(200)->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->postJson('/api/wallet-connections/' . $connId . '/sync')
            ->assertStatus(200)->assertJsonPath('data.status', 'completed');

        $this->withHeaders($headers)->postJson('/api/wallet-connections/' . $connId . '/disconnect')
            ->assertStatus(200)->assertJsonPath('data.status', 'disconnected');

        // Cleanup transaction & account delete
        $this->withHeaders($headers)->deleteJson('/api/transactions/' . $txId)->assertStatus(200);
        $this->withHeaders($headers)->deleteJson('/api/accounts/' . $acc2Id)->assertStatus(200);

        // 13. Logout
        $this->withHeaders($headers)->postJson('/api/logout')
            ->assertStatus(200)->assertJsonPath('success', true);
    }
}
