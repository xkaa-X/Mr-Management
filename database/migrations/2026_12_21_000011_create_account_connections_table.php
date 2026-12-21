<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->string('provider', 50); // mock_wallet, csv, bri_sandbox
            $table->string('status', 20)->default('connected'); // connected, disconnected, error
            $table->string('external_account_ref', 191);
            $table->text('encrypted_token')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'provider', 'external_account_ref'], 'ac_user_provider_ref_unique');
            $table->index(['user_id', 'status'], 'ac_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_connections');
    }
};
