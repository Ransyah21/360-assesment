<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHr;
use App\Support\DataSikap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function simpan(Request $request)
    {
        $request->validate(
            ['foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [
                'foto.required' => 'Pilih foto terlebih dahulu.',
                'foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
                'foto.image' => 'Berkas harus berupa gambar.',
                'foto.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $path = $request->file('foto')->store('foto', 'public');
        $this->ganti($path);

        return back()->with('foto_sukses', 'Foto profil / Kartu ID berhasil diperbarui.');
    }

    public function hapus()
    {
        $this->ganti(null);

        return back()->with('foto_sukses', 'Foto profil berhasil dihapus.');
    }

    private function ganti(?string $baru): void
    {
        $user = Auth::user();
        $username = $user?->username ?? null;
        $lama = null;

        if ($user && Schema::hasColumn('users', 'foto')) {
            $lama = DB::table('users')->where('id', $user->id)->value('foto');
            DB::table('users')->where('id', $user->id)->update(['foto' => $baru]);
        }

        if ($username && Schema::hasTable('karyawan') && Schema::hasColumn('karyawan', 'foto')) {
            $lamaKaryawan = DB::table('karyawan')->where('username', $username)->value('foto');
            $lama = $lama ?: $lamaKaryawan;
            DB::table('karyawan')->where('username', $username)->update([
                'foto' => $baru,
                'updated_at' => now(),
            ]);
        }

        $empId = DataSikap::pengguna()['id_karyawan'] ?? 0;
        if ($empId > 0 && Schema::hasTable('employees') && Schema::hasColumn('employees', 'foto')) {
            $lamaEmp = DB::table('employees')->where('id', $empId)->value('foto');
            $lama = $lama ?: $lamaEmp;
            DB::table('employees')->where('id', $empId)->update(['foto' => $baru]);
        } elseif ($username && Schema::hasTable('employees') && Schema::hasColumn('employees', 'foto')) {
            DB::table('employees')->where('kode', $username)->update(['foto' => $baru]);
        }

        if ($lama && $lama !== $baru) {
            Storage::disk('public')->delete($lama);
        }
    }

    public function gantiPassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();
        if (! $user || ! \Illuminate\Support\Facades\Hash::check($request->password_lama, $user->password)) {
            return back()->with('error', 'Password lama yang Anda masukkan salah.');
        }

        $hashBaru = \Illuminate\Support\Facades\Hash::make($request->password_baru);

        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            \Illuminate\Support\Facades\DB::table('users')
                ->where('id', $user->id)
                ->update(['password' => $hashBaru, 'updated_at' => now()]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('karyawan') && ! empty($user->username)) {
            $updateKaryawan = ['password_hash' => $hashBaru];
            if (\Illuminate\Support\Facades\Schema::hasColumn('karyawan', 'updated_at')) {
                $updateKaryawan['updated_at'] = now();
            }
            \Illuminate\Support\Facades\DB::table('karyawan')
                ->where('username', $user->username)
                ->update($updateKaryawan);
        }

        return back()->with('success', 'Password akun Anda berhasil diperbarui! Gunakan password baru pada login berikutnya.');
    }
}
