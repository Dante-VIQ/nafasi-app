<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surge_alerts', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id')->nullable();
            $table->string('alert_type');          // e.g., 'malaria_season', 'flood_risk', 'weekend_surge'
            $table->string('risk_level');           // low, medium, high, critical
            $table->text('message');
            $table->text('recommended_actions')->nullable();
            $table->date('expected_start_date');
            $table->date('expected_end_date');
            $table->boolean('is_active')->default(true);
            $table->boolean('notification_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('risk_level');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surge_alerts');
    }
};