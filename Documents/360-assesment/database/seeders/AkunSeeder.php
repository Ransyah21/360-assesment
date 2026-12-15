<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Membuat akun untuk setiap karyawan. Kata sandi ini hanya untuk data contoh. */
class AkunSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('Sikap#2026');

        DB::transaction(function () use ($sandi) {
            foreach (DB::table('employees')->whereNull('user_id')->get() as $k) {
                $id = DB::table('users')->insertGetId([
                    'name' => $k->nama, 'username' => $k->kode, 'email' => strtolower($k->kode).'@sikap.test',
                    'password' => $sandi, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('employees')->where('id', $k->id)->update(['user_id' => $id]);
            }
        });
    }
}
