<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\User;
use Database\Seeders\BudgetCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialCoreTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private int $bcaId;
    private int $danaId;
    private int $needsCategoryId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BudgetCategorySeeder::class);

        $this->user = User::factory()->create();
        $this->needsCategoryId = BudgetCategory::where('kind', 'needs')->firstOrFail()->id;

        $bca = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/accounts', [
                'name' => 'Bank BCA',
                'type' => 'bank',
                'masked_number' => '1234567890',
                'opening_balance' => 1000000,
            ])->assertStatus(201);
        $this->bcaId = $bca->json('data.id');
        $this->assertSame('****7890', $bca->json('data.masked_number'));

        $dana = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/accounts', [
                'name' => 'DANA',
                'type' => 'e-wallet',
                'opening_balance' => 200000,
            ])->assertStatus(201);
        $this->danaId = $dana->json('data.id');
    }

    public function test_fin_01_and_fin_02_budget_allocation_respects_actual_income(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/transactions', [
                'financial_account_id' => $this->bcaId,
                'type' => 'income',
                'amount' => 10000000,
                'description' => 'Gaji Bulanan',
                'transaction_at' => now()->toDateString(),
            ])->assertStatus(201);

        // FIN-01: Allocate exactly 10,000,000 -> accepted, unallocated = 0
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/budget-allocations', [
                'budget_category_id' => $this->needsCategoryId,
                'planned_amount' => 10000000,
            ])->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/budget-allocations')
            ->assertStatus(200)
            ->assertJsonPath('data.unallocated_income', 0);

        // FIN-02: Allocate 10,500,000 -> rejected 422
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/budget-allocations', [
                'budget_category_id' => $this->needsCategoryId,
                'planned_amount' => 10500000,
            ])->assertStatus(422);
    }

    public function test_fin_03_and_fin_04_recurring_bills_and_payment_flow(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/recurring-expenses', [
                'budget_category_id' => $this->needsCategoryId,
                'financial_account_id' => $this->bcaId,
                'title' => 'Internet Rumah',
                'amount' => 300000,
                'due_day' => now()->day,
                'frequency' => 'monthly',
            ])->assertStatus(201);

        $scheduledRes = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/scheduled-expenses')
            ->assertStatus(200);

        $scheduledId = $scheduledRes->json('data.0.id');
        $this->assertNotNull($scheduledId);

        // FIN-03: Before payment, total_expenses is 0
        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_expenses', 0);

        // FIN-04: Pay bill -> status becomes paid & expense counted once
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/scheduled-expenses/' . $scheduledId . '/pay', [
                'financial_account_id' => $this->bcaId,
            ])->assertStatus(200)
            ->assertJsonPath('data.status', 'paid');

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_expenses', 300000);
    }

    public function test_fin_05_transfer_updates_balances_without_affecting_income_or_expense(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/transactions', [
                'financial_account_id' => $this->bcaId,
                'counter_account_id' => $this->danaId,
                'type' => 'transfer',
                'amount' => 250000,
                'description' => 'Topup DANA',
                'transaction_at' => now()->toDateString(),
            ])->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.monthly_income', 0)
            ->assertJsonPath('data.summary.total_expenses', 0);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/accounts/' . $this->bcaId)
            ->assertJsonPath('data.current_balance', 750000);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/accounts/' . $this->danaId)
            ->assertJsonPath('data.current_balance', 450000);
    }

    public function test_fin_08_wishlist_progress_and_contributions(): void
    {
        $wishlist = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wishlists', [
                'name' => 'iPhone Baru',
                'target_amount' => 6000000,
            ])->assertStatus(201);

        $wishlistId = $wishlist->json('data.id');

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wishlists/' . $wishlistId . '/contributions', [
                'amount' => 2000000,
                'source' => 'earmark',
            ])->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/wishlists/' . $wishlistId)
            ->assertStatus(200)
            ->assertJsonPath('data.saved_amount', 2000000)
            ->assertJsonPath('data.remaining_amount', 4000000)
            ->assertJsonPath('data.progress_percent', 33.33);

        $savingsCategoryId = BudgetCategory::where('kind', 'savings')->firstOrFail()->id;
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'type' => 'expense',
            'budget_category_id' => $savingsCategoryId,
            'amount' => 2000000,
            'description' => 'Tabungan Wishlist: iPhone Baru',
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_expenses', 2000000);
    }

    public function test_wishlist_image_upload_stores_on_disk_rejects_svg_and_cleans_up(): void
    {
        Storage::fake('public');

        // Reject SVG upload (XSS protection)
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg onload="alert(1)"></svg>');
        $this->actingAs($this->user, 'sanctum')
            ->post('/api/wishlists', [
                'name' => 'Laptop',
                'target_amount' => 10000000,
                'image' => $svg,
            ], ['Accept' => 'application/json'])
            ->assertStatus(422);

        // Accept valid PNG image + thumbnail, store only paths in DB
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $png = UploadedFile::fake()->createWithContent('laptop.png', $tinyPng);
        $thumb = UploadedFile::fake()->createWithContent('thumb.png', $tinyPng);
        $created = $this->actingAs($this->user, 'sanctum')
            ->post('/api/wishlists', [
                'name' => 'Laptop Kerja',
                'target_amount' => 10000000,
                'image' => $png,
                'thumbnail' => $thumb,
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $imagePath = $created->json('data.image_path');
        $thumbUrl = $created->json('data.thumbnail_url');
        $this->assertNotEmpty($imagePath);
        $this->assertStringContainsString('/thumbs/', $thumbUrl);
        Storage::disk('public')->assertExists($imagePath);

        // Delete removes file from storage
        $this->actingAs($this->user, 'sanctum')
            ->deleteJson('/api/wishlists/' . $created->json('data.id'))
            ->assertStatus(200);

        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_fin_10_refund_reduces_net_expense_and_links_original(): void
    {
        $expense = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/transactions', [
                'financial_account_id' => $this->bcaId,
                'budget_category_id' => $this->needsCategoryId,
                'type' => 'expense',
                'amount' => 500000,
                'description' => 'Belanja Online',
                'transaction_at' => now()->toDateString(),
            ])->assertStatus(201);

        $expenseId = $expense->json('data.id');

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/transactions', [
                'financial_account_id' => $this->bcaId,
                'original_transaction_id' => $expenseId,
                'type' => 'refund',
                'amount' => 150000,
                'description' => 'Refund barang rusak',
                'transaction_at' => now()->toDateString(),
            ])->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_expenses', 350000);
    }
}
