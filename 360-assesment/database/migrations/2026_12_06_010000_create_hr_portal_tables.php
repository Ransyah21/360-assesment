<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_divisi')->nullable()->constrained('divisi')->nullOnDelete();
            $table->foreignId('id_atasan')->nullable()->constrained('karyawan')->nullOnDelete();
            $table->string('nama_lengkap', 150);
            $table->string('jabatan', 100);
            $table->string('email')->unique();
            $table->string('no_hp')->nullable();
            $table->string('username')->unique();
            $table->string('password_hash');
            $table->string('role', 30);
            $table->unsignedSmallInteger('percobaan_login')->default(0);
            $table->boolean('is_diblokir')->default(false);
            $table->timestamps();
        });

        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            $table->string('nama_periode', 100);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 20);
            $table->timestamps();
        });

        Schema::create('pengaturan_bobot', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bobot', 50)->unique();
            $table->decimal('persentase', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_periode')->constrained('periode')->cascadeOnDelete();
            $table->foreignId('id_penilai')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('id_yang_dinilai')->constrained('karyawan')->cascadeOnDelete();
            $table->string('hubungan', 30);
            $table->string('status', 20)->default('Assigned');
            $table->timestamps();
        });

        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kompetensi')->constrained('kompetensi')->cascadeOnDelete();
            $table->text('teks_pertanyaan');
            $table->text('rubrik_1');
            $table->text('rubrik_2');
            $table->text('rubrik_3');
            $table->text('rubrik_4');
            $table->text('rubrik_5');
            $table->json('target_rater')->nullable();
            $table->boolean('wajib_catatan')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('hasil_penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_periode')->constrained('periode')->cascadeOnDelete();
            $table->foreignId('id_penugasan')->constrained('penugasan')->cascadeOnDelete();
            $table->foreignId('id_yang_dinilai')->constrained('karyawan')->cascadeOnDelete();
            $table->string('hubungan', 30);
            $table->timestamps();
        });

        Schema::create('detail_skor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_hasil_penilaian')->constrained('hasil_penilaian')->cascadeOnDelete();
            $table->foreignId('id_kompetensi')->nullable()->constrained('kompetensi')->nullOnDelete();
            $table->decimal('skor', 4, 2);
            $table->timestamps();
        });

        Schema::create('rekap_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_periode')->constrained('periode')->cascadeOnDelete();
            $table->foreignId('id_karyawan')->constrained('karyawan')->cascadeOnDelete();
            $table->decimal('total_skor_akhir', 4, 2)->nullable();
            $table->decimal('skor_self', 4, 2)->nullable();
            $table->decimal('skor_others', 4, 2)->nullable();
            $table->decimal('gap_skor', 4, 2)->nullable();
            $table->string('status_laporan', 30)->default('HR Review');
            $table->text('catatan_kalibrasi')->nullable();
            $table->timestamps();
            $table->unique(['id_periode', 'id_karyawan']);
        });

        Schema::create('rekap_nilai_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rekap')->constrained('rekap_laporan')->cascadeOnDelete();
            $table->foreignId('id_kompetensi')->constrained('kompetensi')->cascadeOnDelete();
            $table->string('sumber_penilaian', 100);
            $table->unsignedSmallInteger('jumlah_penilai')->default(0);
            $table->decimal('rata_rata_skor', 4, 2);
            $table->timestamps();
        });

        Schema::create('idp_plan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rekap')->unique()->constrained('rekap_laporan')->cascadeOnDelete();
            $table->foreignId('id_karyawan')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('id_atasan')->nullable()->constrained('karyawan')->nullOnDelete();
            $table->text('pemicu')->nullable();
            $table->string('status_idp', 30)->default('Planned');
            $table->text('rencana_aksi')->nullable();
            $table->dateTime('jadwal_1on1')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('aksi', 150);
            $table->text('detail');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('idp_plan');
        Schema::dropIfExists('rekap_nilai_detail');
        Schema::dropIfExists('rekap_laporan');
        Schema::dropIfExists('detail_skor');
        Schema::dropIfExists('hasil_penilaian');
        Schema::dropIfExists('pertanyaan');
        Schema::dropIfExists('penugasan');
        Schema::dropIfExists('pengaturan_bobot');
        Schema::dropIfExists('periode');
        Schema::dropIfExists('karyawan');
    }
};
