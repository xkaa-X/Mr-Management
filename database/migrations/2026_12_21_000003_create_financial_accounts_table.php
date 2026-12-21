<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20); // cash, bank, e-wallet
            $table->string('provider_name', 100)->nullable();
            $table->string('masked_number', 32)->nullable();
            $table->bigInteger('opening_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_active'], 'fa_user_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_accounts');
    }
};
