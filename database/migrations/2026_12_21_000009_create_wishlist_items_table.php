<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('image_path', 255)->nullable();
            $table->string('icon', 50)->nullable();
            $table->unsignedBigInteger('target_amount');
            $table->date('target_date')->nullable();
            $table->string('status', 20)->default('active'); // active, completed, cancelled
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status'], 'wi_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};
