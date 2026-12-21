<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active'); // active, closed, archived
            $table->timestamps();

            $table->unique(['user_id', 'start_date', 'end_date'], 'fp_user_dates_unique');
            $table->index(['user_id', 'status'], 'fp_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_periods');
    }
};
