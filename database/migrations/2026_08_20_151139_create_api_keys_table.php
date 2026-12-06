<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('name');                 // e.g., "Mobile App", "Partner Dashboard"
            $table->string('key_hash')->unique();    // Store only hash, never the plain key
            $table->string('tenant_id')->nullable(); // null = global access
            $table->string('status')->default('active'); // active, suspended, revoked
            $table->integer('rate_limit')->default(60); // requests per minute
            $table->integer('requests_today')->default(0);
            $table->date('request_date')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};