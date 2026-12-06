<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();
            $t->decimal('skor_rata', 3, 2)->default(0); // contoh sementara
        });
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->unique(); // dihubungkan dengan login
            $t->string('kode')->unique();
            $t->string('nama');
            $t->string('jabatan');
            $t->foreignId('division_id')->constrained('divisions');
            $t->unsignedBigInteger('atasan_id')->nullable();
        });
        Schema::create('periods', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();
            $t->date('mulai');
            $t->date('selesai');
            $t->boolean('aktif')->default(false);
        });
        Schema::create('competencies', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->text('deskripsi');
            $t->unsignedTinyInteger('bobot');
            $t->decimal('target', 3, 2);
        });
        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('period_id')->constrained('periods');
            $t->foreignId('penilai_id')->constrained('employees');
            $t->foreignId('dinilai_id')->constrained('employees');
            $t->string('sumber'); // atasan, setim, bawahan, lintas, diri
            $t->string('status')->default('menunggu');
            $t->text('saran')->nullable();
            $t->timestamps();
            $t->unique(['period_id', 'penilai_id', 'dinilai_id']);
        });
        Schema::create('assessment_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $t->foreignId('competency_id')->constrained('competencies');
            $t->unsignedTinyInteger('skor');
            $t->text('catatan');
            $t->unique(['assessment_id', 'competency_id']);
        });
        Schema::create('development_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees');
            $t->foreignId('period_id')->constrained('periods');
            $t->string('judul');
            $t->string('prioritas');
            $t->text('isi');
        });
    }

    public function down(): void
    {
        foreach (['development_plans', 'assessment_scores', 'assessments', 'competencies', 'periods', 'employees', 'divisions'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
