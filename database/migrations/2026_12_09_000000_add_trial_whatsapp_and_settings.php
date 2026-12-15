<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin can block WhatsApp for a clinic (e.g. WhatsApp bill not paid).
        // clinics.whatsapp_enabled now means: "the clinic chose to use WhatsApp".
        Schema::table('clinics', function (Blueprint $table) {
            $table->boolean('whatsapp_blocked')->default(false);
        });

        // Settings the admin changes from the admin panel (trial days, trial credit, default prices)
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // One real person = one account: a.b+x@gmail.com and ab@gmail.com are the same Gmail inbox
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_canonical')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_canonical']);
            $table->dropColumn('email_canonical');
        });

        Schema::dropIfExists('app_settings');

        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn('whatsapp_blocked');
        });
    }
};
