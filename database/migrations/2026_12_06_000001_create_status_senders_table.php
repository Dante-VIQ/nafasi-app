<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phone numbers allowed to update a provider's status by SMS. Staff numbers only, never the public's.
        Schema::create('nf_status_senders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('nf_providers')->cascadeOnDelete();
            $table->string('phone', 16)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_status_senders');
    }
};
