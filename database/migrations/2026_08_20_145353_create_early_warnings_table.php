<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('early_warnings', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->string('warning_type');      // disease_outbreak, facility_overload, unusual_spike
            $table->string('severity');          // low, medium, high, critical
            $table->text('description');
            $table->json('data')->nullable();    // supporting metrics
            $table->boolean('is_active')->default(true);
            $table->boolean('notification_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('warning_type');
            $table->index('severity');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('early_warnings');
    }
};