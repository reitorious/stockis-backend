<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // Contoh: 2026-06-02-storageId-itemId
            $table->date('date');
            $table->foreignId('storage_id')->constrained('storages')->onDelete('cascade');
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->integer('total_box');
            $table->integer('total_pcs');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_stock_balances');
    }
};
