<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_divisi', 100);
            $table->timestamps();
        });

        Schema::create('kompetensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_divisi')->nullable()->constrained('divisi')->nullOnDelete();
            $table->string('nama_kompetensi', 150);
            $table->string('jenis_kompetensi', 20);
            $table->decimal('bobot_persen', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kompetensi');
        Schema::dropIfExists('divisi');
    }
};
