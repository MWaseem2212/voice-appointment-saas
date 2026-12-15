<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('stripe');
            $table->string('provider_ref')->nullable()->unique(); // the Checkout Session id
            $table->string('kind');                                // plan | topup
            $table->string('plan_key')->nullable();
            $table->decimal('amount', 12, 2);                      // what the clinic pays, in $currency
            $table->string('currency', 8);
            $table->decimal('credit', 12, 2)->default(0);          // credit given after payment
            $table->unsignedSmallInteger('days')->default(0);      // plan days given after payment
            $table->string('status')->default('pending');          // pending | paid | cancelled | failed
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
