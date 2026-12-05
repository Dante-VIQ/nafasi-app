<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The single-database core. None of these tables holds anything about a
 * member of the public: no names, numbers, sessions or exact locations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nf_areas', function (Blueprint $table) {
            $table->id();
            $table->string('county');
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
            $table->unique(['county', 'name']);
        });

        Schema::create('nf_providers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type');
            $table->string('county');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('phone');
            $table->string('landmark')->nullable();
            $table->json('capabilities');
            $table->json('does_not_handle')->nullable();
            $table->json('payment')->nullable();
            $table->boolean('open_24h')->default(false);
            $table->string('opens_at', 5)->nullable();
            $table->string('closes_at', 5)->nullable();
            $table->date('verified_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('overflow_provider_id')->nullable()->constrained('nf_providers')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('nf_area_provider', function (Blueprint $table) {
            $table->foreignId('area_id')->constrained('nf_areas')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('nf_providers')->cascadeOnDelete();
            $table->primary(['area_id', 'provider_id']);
        });

        Schema::create('nf_status_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('nf_providers')->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamp('reported_at');
            $table->index(['provider_id', 'reported_at']);
        });

        Schema::create('nf_search_counts', function (Blueprint $table) {
            $table->id();
            $table->string('need');
            $table->unsignedBigInteger('area_id')->default(0); // 0 = unknown area
            $table->dateTime('hour');
            $table->boolean('matched');
            $table->unsignedInteger('total')->default(0);
            $table->unique(['need', 'area_id', 'hour', 'matched']);
        });
    }

    public function down(): void
    {
        foreach (['nf_search_counts', 'nf_status_updates', 'nf_area_provider', 'nf_providers', 'nf_areas'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
