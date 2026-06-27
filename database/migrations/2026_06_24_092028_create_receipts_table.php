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
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('type', ['IN', 'OUT', 'RETURN', 'DEFECT']);
            $table->date('date');
            $table->text('desc')->nullable();
            $table->enum('delivery_status', ['Draft', 'Sending', 'Received', 'Cancelled']);
            $table->foreignId('from_storage_id')->nullable()->constrained('storages')->onDelete('set null');
            $table->foreignId('to_storage_id')->nullable()->constrained('storages')->onDelete('set null');
            $table->foreignId('reference_receipt_id')->nullable()->constrained('receipts')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
