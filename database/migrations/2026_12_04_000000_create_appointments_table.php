<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('phone', 20);
            $table->date('appointment_date');
            $table->string('appointment_time', 5);          // HH:MM
            $table->text('details')->nullable();            // filled by voice or typing
            $table->string('public_token', 64)->unique();   // used in the shareable link
            $table->string('whatsapp_status', 20)->default('pending'); // pending | sent | failed
            $table->text('whatsapp_error')->nullable();
            $table->timestamp('whatsapp_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
