<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vehicles that can be sent: ambulances, fire engines, police vehicles.
        Schema::create('nf_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->foreignId('provider_id')->nullable()->constrained('nf_providers')->nullOnDelete();
            $table->string('phone', 20);
            $table->string('status', 20)->default('free');
            $table->timestamp('status_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('located_at')->nullable();
            $table->unsignedBigInteger('current_incident_id')->nullable()->index();
            $table->boolean('is_active')->default(true);
        });

        // No names, no symptoms, no free text beyond a place description. Place details are cleared after a few days.
        Schema::create('nf_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 8)->unique();
            $table->string('need', 40);
            $table->string('priority', 10)->default('urgent');
            $table->foreignId('area_id')->nullable()->constrained('nf_areas')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('landmark', 150)->nullable();
            $table->string('status', 12)->default('open');
            $table->foreignId('destination_provider_id')->nullable()->constrained('nf_providers')->nullOnDelete();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('closed_at')->nullable();
        });

        // Every step with its time: this is what shows how long help takes.
        Schema::create('nf_incident_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('nf_incidents')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('nf_units')->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event', 20);
            $table->timestamp('at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_incident_events');
        Schema::dropIfExists('nf_incidents');
        Schema::dropIfExists('nf_units');
    }
};
