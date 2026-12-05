<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Menyalin data SIKAP (employees, divisions, competencies, periods)
 * ke tabel portal HR (karyawan, divisi, kompetensi, periode),
 * lalu membuat akun HR Admin.
 *
 * Login HR : HR-001 / password123
 * Karyawan : EMP-xxx (password default portal HR: password123)
 */
class HrSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->salinDataSikap();
            $this->bobotDefault();
            $this->akunHr();
        });
    }

    private function salinDataSikap(): void
    {
        if (DB::table('karyawan')->exists()) {
            return;
        }

        $now = now();
        $hash = Hash::make('password123');

        foreach (DB::table('divisions')->orderBy('id')->get() as $d) {
            DB::table('divisi')->insert([
                'id' => $d->id,
                'nama_divisi' => $d->nama,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Atasan divisi selalu punya id lebih kecil, jadi aman untuk foreign key.
        foreach (DB::table('employees')->orderBy('id')->get() as $e) {
            DB::table('karyawan')->insert([
                'id' => $e->id,
                'id_divisi' => $e->division_id,
                'id_atasan' => $e->atasan_id,
                'nama_lengkap' => $e->nama,
                'jabatan' => $e->jabatan,
                'email' => strtolower($e->kode).'@perusahaan.test',
                'username' => $e->kode,
                'password_hash' => $hash,
                'role' => str_starts_with($e->jabatan, 'Head of') ? 'atasan' : 'karyawan',
                'percobaan_login' => 0,
                'is_diblokir' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DB::table('competencies')->orderBy('id')->get() as $c) {
            DB::table('kompetensi')->insert([
                'id' => $c->id,
                'id_divisi' => null,
                'nama_kompetensi' => $c->nama,
                'jenis_kompetensi' => $c->nama === 'Kompetensi Teknis Divisi' ? 'Teknis' : 'Core',
                'bobot_persen' => $c->bobot,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DB::table('periods')->orderBy('id')->get() as $p) {
            DB::table('periode')->insert([
                'id' => $p->id,
                'nama_periode' => $p->nama,
                'tanggal_mulai' => $p->mulai,
                'tanggal_selesai' => $p->selesai,
                'status' => $p->aktif ? 'Active' : 'Closed',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function bobotDefault(): void
    {
        // Nama bobot mengikuti form di view hr.periode.
        // Core + Teknis = 100, dan lima sumber penilai = 100.
        $bobot = [
            'Core' => 80, 'Teknis' => 20,
            'Self' => 10, 'Atasan' => 30, 'Rekan Setim' => 25, 'Bawahan' => 15, 'Lintas Divisi' => 20,
        ];

        foreach ($bobot as $nama => $persen) {
            DB::table('pengaturan_bobot')->updateOrInsert(
                ['nama_bobot' => $nama],
                ['persentase' => $persen, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function akunHr(): void
    {
        $hash = Hash::make('password123');

        // 1) Data di portal HR
        DB::table('karyawan')->updateOrInsert(
            ['username' => 'HR-001'],
            [
                'id_divisi' => null,
                'id_atasan' => null,
                'nama_lengkap' => 'Admin HR',
                'jabatan' => 'HR Admin',
                'email' => 'hr@perusahaan.test',
                'role' => 'hr_admin',
                'password_hash' => $hash,
                'percobaan_login' => 0,
                'is_diblokir' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 2) Akun login sistem (tabel users). Kolom opsional dicek dulu.
        $user = [
            'name' => 'Admin HR',
            'password' => $hash,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        foreach (['username' => 'HR-001', 'percobaan_gagal' => 0, 'diblokir_pada' => null] as $kolom => $nilai) {
            if (Schema::hasColumn('users', $kolom)) {
                $user[$kolom] = $nilai;
            }
        }

        DB::table('users')->updateOrInsert(['email' => 'hr@perusahaan.test'], $user);
    }
}
