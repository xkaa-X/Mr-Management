<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wishlist_item_id')->constrained('wishlist_items')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('contributed_at');
            $table->string('source', 20)->default('earmark'); // earmark, transfer
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['wishlist_item_id', 'contributed_at'], 'wc_item_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_contributions');
    }
};
