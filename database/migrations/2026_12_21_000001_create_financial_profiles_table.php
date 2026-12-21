<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('currency_code', 3)->default('IDR');
            $table->unsignedTinyInteger('payday_day')->default(25);
            $table->unsignedBigInteger('default_monthly_income')->default(0);
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('data_source_preference', 20)->default('manual'); // manual, csv, mock_wallet
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_profiles');
    }
};
