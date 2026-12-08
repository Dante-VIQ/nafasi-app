<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('agency', 20)->nullable());

        Schema::create('nf_missing_cases', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 6)->unique();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('agency', 20);
            $t->text('child_name')->nullable();            // encrypted
            $t->unsignedTinyInteger('age')->nullable();
            $t->text('description')->nullable();           // encrypted
            $t->string('last_seen_place', 150)->nullable();
            $t->dateTime('last_seen_at')->nullable();
            $t->string('contact_phone', 20);               // the station people can call
            $t->string('photo_path')->nullable();
            $t->boolean('person_authorised')->default(false);
            $t->text('person_description')->nullable();    // encrypted
            $t->string('person_photo_path')->nullable();
            $t->string('status', 10)->default('active');   // active, found, closed, expired
            $t->dateTime('expires_at');
            $t->dateTime('closed_at')->nullable();
            $t->dateTime('created_at');
        });

        Schema::create('nf_sightings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('nf_missing_cases')->cascadeOnDelete();
            $t->string('place', 150);
            $t->string('seen_when', 60)->nullable();
            $t->string('note', 300)->nullable();
            $t->dateTime('created_at');   // no name, no phone, no IP, no location of the sender
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_sightings');
        Schema::dropIfExists('nf_missing_cases');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('agency'));
    }
};
