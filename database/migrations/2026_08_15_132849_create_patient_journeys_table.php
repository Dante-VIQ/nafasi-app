<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_journeys', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->string('session_id');                 // Temporary, anonymous
            $table->string('patient_reference')->nullable(); // Internal reference, not personal
            $table->string('stage');                       // search, routed, booked, arrived, completed, dispatched, escalated, resolved
            $table->unsignedBigInteger('facility_id')->nullable();
            $table->unsignedBigInteger('interaction_outcome_id')->nullable();
            $table->json('metadata')->nullable();          // Extra context (risk level, decision, etc.)
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index('session_id');
            $table->index('stage');
            $table->index('facility_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_journeys');
    }
};