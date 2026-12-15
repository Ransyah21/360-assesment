<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoginController extends Controller
{
    private const BATAS = 3;

    public function form()
    {
        return view('auth.login');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(
            ['username' => ['required', 'string', 'max:50'], 'password' => ['required', 'string']],
            ['username.required' => 'Username atau NIK wajib diisi.', 'password.required' => 'Kata sandi wajib diisi.']
        );
        $username = strtoupper(trim($data['username']));
        $akun = DB::table('users')->where('username', $username)->first();
        $karyawan = Schema::hasTable('karyawan')
            ? DB::table('karyawan')->where('username', $username)->first()
            : null;

        if ($karyawan && isset($karyawan->status_aktif) && ! $karyawan->status_aktif) {
            return back()->withErrors(['login' => 'Akun Anda berstatus Nonaktif (Resign / Keluar). Hubungi HRD untuk informasi lebih lanjut.'])->onlyInput('username');
        }

        if ($akun?->diblokir_pada || ($karyawan && $karyawan->is_diblokir)) {
            return $this->diblokir();
        }

        if (Auth::attempt(['username' => $username, 'password' => $data['password']])) {
            DB::table('users')->where('id', $akun->id)->update(['percobaan_gagal' => 0, 'diblokir_pada' => null]);
            if ($karyawan) {
                DB::table('karyawan')->where('id', $karyawan->id)->update(['percobaan_login' => 0, 'is_diblokir' => false]);
            }
            $request->session()->regenerate();

            $peran = \App\Http\Middleware\PastikanPeran::peranPengguna(Auth::user());

            return redirect()->intended($peran === 'hr_admin' ? '/hr/dashboard' : route('dashboard'));
        }

        $pesan = 'Gagal masuk. Periksa kembali username dan kata sandi.';
        if ($akun) {
            DB::table('users')->where('id', $akun->id)->increment('percobaan_gagal');
            $gagal = DB::table('users')->where('id', $akun->id)->value('percobaan_gagal');

            if ($karyawan) {
                DB::table('karyawan')->where('id', $karyawan->id)->update(['percobaan_login' => $gagal]);
            }

            if ($gagal >= self::BATAS) {
                DB::table('users')->where('id', $akun->id)->update(['diblokir_pada' => now()]);
                if ($karyawan) {
                    DB::table('karyawan')->where('id', $karyawan->id)->update(['is_diblokir' => true, 'percobaan_login' => $gagal]);
                }

                return $this->diblokir();
            }
            $pesan .= ' Sisa percobaan: ' . (self::BATAS - $gagal) . '.';
        }

        return back()->withErrors(['login' => $pesan])->onlyInput('username');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function diblokir()
    {
        return back()->withErrors(['login' => 'Akun diblokir karena 3x salah kata sandi. Silakan hubungi HRD untuk membuka blokir.'])->onlyInput('username');
    }
}