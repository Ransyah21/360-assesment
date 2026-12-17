<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaan', fn (Blueprint $t) => $t->unsignedBigInteger('id_divisi')->nullable());
    }

    public function down(): void
    {
        Schema::table('pertanyaan', fn (Blueprint $t) => $t->dropColumn('id_divisi'));
    }
};
