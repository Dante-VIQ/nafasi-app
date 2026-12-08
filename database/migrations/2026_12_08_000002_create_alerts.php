<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nf_incidents', function (Blueprint $table) {
            $table->string('source', 10)->default('desk');            // desk: typed in by a dispatcher; public: a request for help
            $table->string('public_token', 16)->nullable()->unique(); // lets the caller see who is coming, without an account
            $table->text('callback_phone')->nullable();               // encrypted; cleared after 24 hours
            $table->timestamp('last_alert_at')->nullable();
        });

        Schema::table('nf_incident_events', function (Blueprint $table) {
            $table->foreignId('provider_id')->nullable()->constrained('nf_providers')->nullOnDelete();
        });

        // One text to one duty phone at a station, and what came back.
        Schema::create('nf_incident_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('nf_incidents')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('nf_providers')->cascadeOnDelete();
            $table->string('phone', 16);
            $table->boolean('sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->string('response', 10)->nullable(); // yes, no, false
            $table->timestamp('responded_at')->nullable();
            $table->unique(['incident_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nf_incident_alerts');
        Schema::table('nf_incident_events', fn (Blueprint $t) => $t->dropConstrainedForeignId('provider_id'));
        Schema::table('nf_incidents', fn (Blueprint $t) => $t->dropColumn(['source', 'public_token', 'callback_phone', 'last_alert_at']));
    }
};
