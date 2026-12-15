<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A clinic or hospital can have many doctors (optional): one name per line.
        Schema::table('clinics', function (Blueprint $table) {
            $table->text('doctors')->nullable();
        });

        // The doctor chosen for one appointment (optional)
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('doctor_name')->nullable();
        });

        // keep the single doctor name that older clinics already had
        DB::table('clinics')->whereNotNull('doctor_name')->where('doctor_name', '!=', '')
            ->update(['doctors' => DB::raw('doctor_name')]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('doctor_name');
        });

        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn('doctors');
        });
    }
};
