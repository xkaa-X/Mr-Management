<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_period_id')->constrained('financial_periods')->cascadeOnDelete();
            $table->foreignId('budget_category_id')->constrained('budget_categories')->restrictOnDelete();
            $table->unsignedBigInteger('planned_amount')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['financial_period_id', 'budget_category_id'], 'ba_period_category_unique');
            $table->index(['user_id', 'financial_period_id'], 'ba_user_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_allocations');
    }
};
