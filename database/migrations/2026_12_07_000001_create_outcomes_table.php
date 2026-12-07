<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Anonymous tallies only: which provider, which day, which answer, how many. No who, no what was needed.
        Schema::create('nf_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('nf_providers')->cascadeOnDelete();
            $table->date('day');
            $table->string('outcome', 20);
            $table->unsignedInteger('total')->default(0);
            $table->unique(['provider_id', 'day', 'outcome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_outcomes');
    }
};
