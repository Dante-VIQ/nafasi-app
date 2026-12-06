<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_ratings', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->string('session_id');
            $table->string('rating_type');       // facility, responder, rider, coordinator
            $table->unsignedBigInteger('target_id'); // facility_id, responder_id, rider_id, etc.
            $table->integer('rating')->default(5);   // 1-5 stars
            $table->text('comment')->nullable();     // anonymized feedback
            $table->boolean('is_anonymous')->default(true);
            $table->boolean('would_recommend')->default(true);
            $table->string('interaction_type')->nullable(); // booking, dispatch, crisis, referral
            $table->timestamp('rated_at')->nullable();
            $table->timestamps();

            $table->index('rating_type');
            $table->index('target_id');
            $table->index('rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_ratings');
    }
};