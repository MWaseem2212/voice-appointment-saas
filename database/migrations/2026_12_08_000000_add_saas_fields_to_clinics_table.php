<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            // clinic profile: goes into every WhatsApp message automatically
            $table->text('address')->nullable();
            $table->string('doctor_name')->nullable();
            $table->unsignedSmallInteger('arrive_before_minutes')->default(15);
            $table->text('instructions')->nullable();
            $table->string('maps_link', 500)->nullable();

            // account / subscription (admin controls these)
            $table->string('status', 20)->default('trial');      // trial | active | suspended
            $table->string('plan_name', 50)->nullable();
            $table->date('valid_until')->nullable();
            $table->string('suspended_reason')->nullable();

            // price of one voice appointment (Groq cost), message price already exists
            $table->decimal('voice_rate', 8, 2)->default(2);
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn([
                'address', 'doctor_name', 'arrive_before_minutes', 'instructions', 'maps_link',
                'status', 'plan_name', 'valid_until', 'suspended_reason', 'voice_rate',
            ]);
        });
    }
};
