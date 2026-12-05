<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id');
            $table->string('plan'); // chemist, clinic, hospital, government, enterprise
            $table->string('status')->default('trialing'); // trialing, active, past_due, cancelled, expired
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('currency', 10)->default('KES');
            $table->string('billing_cycle')->default('monthly'); // monthly, annual
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('payment_method')->nullable(); // mpesa, airtel, bank, cash
            $table->string('payment_reference')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('status');
            $table->index('plan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};