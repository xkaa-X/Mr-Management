<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_expense_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('budget_category_id')->constrained('budget_categories')->restrictOnDelete();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->string('title', 150);
            $table->unsignedBigInteger('amount');
            $table->unsignedTinyInteger('due_day'); // 1..31
            $table->string('frequency', 20)->default('monthly'); // monthly, weekly, yearly
            $table->boolean('is_active')->default(true);
            $table->date('next_due_date')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active'], 'ret_user_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expense_templates');
    }
};
