<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HrSeeder extends Seeder
{
    public function run(): void
    {
        // Akun untuk portal HR (tabel karyawan punya temen)
        DB::table('karyawan')->updateOrInsert(
            ['username' => 'HR-001'],
            [
                'nama_lengkap'    => 'Admin HR',
                'jabatan'         => 'HR Admin',
                'email'           => 'hr@example.com',
                'role'            => 'HR Admin', // SESUAIKAN dengan hasil git grep
                'password_hash'   => Hash::make('password123'),
                'percobaan_login' => 0,
                'is_diblokir'     => false,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]
        );

        // Akun login di sistem lu (tabel users)
        DB::table('users')->updateOrInsert(
            ['username' => 'HR-001'],
            [
                'name'             => 'Admin HR',
                'email'            => 'hr@example.com',
                'password'         => Hash::make('password123'),
                'percobaan_gagal'  => 0,
                'diblokir_pada'    => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]
        );
    }
}
