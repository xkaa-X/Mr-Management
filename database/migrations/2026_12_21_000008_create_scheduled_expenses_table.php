<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recurring_template_id')->constrained('recurring_expense_templates')->cascadeOnDelete();
            $table->foreignId('financial_period_id')->constrained('financial_periods')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->date('due_date');
            $table->unsignedBigInteger('expected_amount');
            $table->string('status', 20)->default('planned'); // planned, paid, overdue, cancelled
            $table->timestamps();

            $table->unique(['recurring_template_id', 'financial_period_id', 'due_date'], 'se_template_period_due_unique');
            $table->index(['user_id', 'financial_period_id', 'status'], 'se_user_period_status_idx');
            $table->index(['user_id', 'due_date'], 'se_user_due_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_expenses');
    }
};
