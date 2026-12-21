<?php

namespace Tests\Feature;

use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\BudgetCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BudgetCategorySeeder::class);
    }

    public function test_user_can_register_login_and_logout(): void
    {
        $registerRes = $this->postJson('/api/register', [
            'name' => 'Kaa Tester',
            'email' => 'kaa@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'payday_day' => 25,
        ]);

        $registerRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'financial_profile'], 'token']]);

        $registerRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $registerRes->assertHeader('X-Frame-Options', 'DENY');

        $loginRes = $this->postJson('/api/login', [
            'email' => 'kaa@example.com',
            'password' => 'SecurePass123',
        ]);

        $loginRes->assertStatus(200)->assertJsonPath('success', true);
        $token = $loginRes->json('data.token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'kaa@example.com');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout')
            ->assertStatus(200);
    }

    public function test_fin_07_user_cannot_access_other_users_transaction_or_account(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $accountB = FinancialAccount::create([
            'user_id' => $userB->id,
            'name' => 'BCA User B',
            'type' => 'bank',
            'masked_number' => '****9999',
            'opening_balance' => 1000000,
        ]);

        $txB = Transaction::create([
            'user_id' => $userB->id,
            'financial_account_id' => $accountB->id,
            'type' => 'expense',
            'source' => 'manual',
            'status' => 'confirmed',
            'amount' => 50000,
            'description' => 'Rahasia User B',
            'transaction_at' => now()->toDateString(),
        ]);

        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/transactions/' . $txB->id)
            ->assertStatus(404);

        $this->actingAs($userA, 'sanctum')
            ->patchJson('/api/transactions/' . $txB->id, ['amount' => 1000])
            ->assertStatus(404);

        $this->actingAs($userA, 'sanctum')
            ->deleteJson('/api/transactions/' . $txB->id)
            ->assertStatus(404);

        $this->actingAs($userA, 'sanctum')
            ->postJson('/api/transactions', [
                'financial_account_id' => $accountB->id,
                'type' => 'expense',
                'amount' => 10000,
                'description' => 'IDOR attempt',
                'transaction_at' => now()->toDateString(),
            ])
            ->assertStatus(404);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/dashboard')->assertStatus(401);
    }
}
