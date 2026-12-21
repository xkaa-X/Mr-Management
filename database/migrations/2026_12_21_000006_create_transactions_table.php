<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_period_id')->nullable()->constrained('financial_periods')->nullOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('counter_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('budget_category_id')->nullable()->constrained('budget_categories')->restrictOnDelete();
            $table->foreignId('original_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('type', 20); // income, expense, transfer, refund
            $table->string('source', 20)->default('manual'); // manual, csv, wallet
            $table->string('status', 20)->default('confirmed'); // confirmed, pending, cancelled
            $table->unsignedBigInteger('amount');
            $table->string('description', 255);
            $table->text('notes')->nullable();
            $table->date('transaction_at');
            $table->uuid('transfer_group_id')->nullable();
            $table->string('external_reference', 191)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'source', 'external_reference'], 'tx_user_source_extref_unique');
            $table->index(['user_id', 'financial_period_id', 'status'], 'tx_user_period_status_idx');
            $table->index(['user_id', 'transaction_at'], 'tx_user_date_idx');
            $table->index(['user_id', 'type', 'status'], 'tx_user_type_status_idx');
            $table->index('budget_category_id', 'tx_category_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
