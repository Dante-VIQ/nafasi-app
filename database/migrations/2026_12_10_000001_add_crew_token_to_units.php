<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nf_units', fn (Blueprint $t) => $t->string('crew_token', 24)->nullable()->unique());

        foreach (DB::table('nf_units')->whereNull('crew_token')->pluck('id') as $id) {
            DB::table('nf_units')->where('id', $id)->update(['crew_token' => strtolower(Str::random(24))]);
        }
    }

    public function down(): void
    {
        Schema::table('nf_units', fn (Blueprint $t) => $t->dropColumn('crew_token'));
    }
};
