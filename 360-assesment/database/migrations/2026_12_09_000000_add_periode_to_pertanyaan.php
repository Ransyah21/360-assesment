<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaan', fn (Blueprint $t) => $t->unsignedBigInteger('id_periode')->nullable());
        // Soal lama dipindahkan ke periode terbaru.
        DB::table('pertanyaan')->update(['id_periode' => DB::table('periode')->max('id')]);
    }

    public function down(): void
    {
        Schema::table('pertanyaan', fn (Blueprint $t) => $t->dropColumn('id_periode'));
    }
};