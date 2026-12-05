<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info'); // info, warning, maintenance, alert
            $table->string('target_type')->default('all'); // all, tenant, facility
            $table->string('target_id')->nullable();      // tenant_id or facility_id
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('type');
            $table->index('target_type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_notifications');
    }
};