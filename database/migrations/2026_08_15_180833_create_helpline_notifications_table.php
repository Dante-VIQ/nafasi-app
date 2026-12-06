<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpline_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id')->nullable();
            $table->string('crisis_type');
            $table->string('partner_name');
            $table->string('language', 10)->default('sw');
            $table->text('message');
            $table->string('status')->default('sent'); // sent, failed, acknowledged
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('crisis_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpline_notifications');
    }
};