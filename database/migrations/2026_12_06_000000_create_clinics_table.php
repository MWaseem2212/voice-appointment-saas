<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();                 // clinic contact (optional)
            $table->boolean('whatsapp_enabled')->default(true);      // admin can switch WhatsApp off for a clinic
            $table->decimal('credit_balance', 12, 2)->default(0);    // prepaid credit left (Rs)
            $table->decimal('rate_per_message', 8, 2)->default(10);  // what the clinic is charged per message (Rs)
            $table->decimal('low_balance_threshold', 12, 2)->default(100); // warn when balance is at or below this
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
