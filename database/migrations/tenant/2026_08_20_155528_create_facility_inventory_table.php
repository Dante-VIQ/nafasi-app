<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('item_type');        // drug, equipment, supply, vaccine
            $table->string('item_name');
            $table->string('category')->nullable(); // emergency, surgical, diagnostic, pharmaceutical
            $table->integer('quantity')->default(0);
            $table->integer('minimum_stock')->default(0);
            $table->string('unit')->default('units'); // units, vials, boxes, bottles
            $table->boolean('is_available')->default(true);
            $table->boolean('is_critical')->default(false); // critical items are checked for routing
            $table->timestamp('last_restocked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index('facility_id');
            $table->index('item_type');
            $table->index('is_available');
            $table->index('is_critical');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_inventory');
    }
};