<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ledger: every rupee that goes in (top-up) or out (message) is one row.
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                     // topup | message | refund
            $table->decimal('amount', 12, 2);               // + adds credit, - removes credit
            $table->decimal('balance_after', 12, 2);
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
    }
};
