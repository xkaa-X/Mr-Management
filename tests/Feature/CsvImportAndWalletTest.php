<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BudgetCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CsvImportAndWalletTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private int $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BudgetCategorySeeder::class);
        $this->user = User::factory()->create();

        $res = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/accounts', [
                'name' => 'Bank Mandiri',
                'type' => 'bank',
                'opening_balance' => 500000,
            ])->assertStatus(201);

        $this->accountId = $res->json('data.id');
    }

    public function test_fin_06_csv_import_is_idempotent_and_sanitizes_formula_injection(): void
    {
        $csvContent = implode("\n", [
            'date,description,amount,type,external_reference',
            now()->toDateString() . ',=cmd|calc,45000,expense,CSV-REF-001',
            now()->toDateString() . ',Gaji Tambahan,500000,income,CSV-REF-002',
        ]);

        $file1 = UploadedFile::fake()->createWithContent('statement.csv', $csvContent);

        $batch1 = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/imports/csv', [
                'file' => $file1,
                'financial_account_id' => $this->accountId,
            ])->assertStatus(201);

        $batchId1 = $batch1->json('data.id');

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/imports/' . $batchId1)
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.imported_rows', 2)
            ->assertJsonPath('data.rejected_rows', 0);

        // Verify formula injection was neutralized with leading apostrophe
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'description' => "'=cmd|calc",
            'external_reference' => 'CSV-REF-001',
        ]);

        // Re-import exact same CSV -> should reject both as duplicates
        $file2 = UploadedFile::fake()->createWithContent('statement.csv', $csvContent);
        $batch2 = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/imports/csv', [
                'file' => $file2,
                'financial_account_id' => $this->accountId,
            ])->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/imports/' . $batch2->json('data.id'))
            ->assertStatus(200)
            ->assertJsonPath('data.imported_rows', 0)
            ->assertJsonPath('data.rejected_rows', 2);
    }

    public function test_mock_wallet_connect_sync_and_disconnect(): void
    {
        $conn = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wallet-connections', [
                'financial_account_id' => $this->accountId,
                'provider' => 'mock_wallet',
                'external_account_ref' => 'WALLET-MOCK-123',
            ])->assertStatus(201);

        $connId = $conn->json('data.id');

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wallet-connections/' . $connId . '/sync')
            ->assertStatus(200)
            ->assertJsonPath('data.imported_rows', 2);

        // Second sync on same day is idempotent
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wallet-connections/' . $connId . '/sync')
            ->assertStatus(200)
            ->assertJsonPath('data.imported_rows', 0)
            ->assertJsonPath('data.rejected_rows', 2);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/wallet-connections/' . $connId . '/disconnect')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'disconnected');
    }
}
