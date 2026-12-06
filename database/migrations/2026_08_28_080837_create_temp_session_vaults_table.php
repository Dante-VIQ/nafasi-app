<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('temp_session_vaults', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('session_id');
            $table->string('tenant_id')->nullable();
            $table->string('emergency_type')->nullable();
            $table->text('situation_text')->nullable();      // anonymized
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('location_description')->nullable();
            $table->string('contact_phone')->nullable();     // only if caller provides it
            $table->json('metadata')->nullable();            // risk, intent, etc.
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('session_id');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temp_session_vaults');
    }
};
