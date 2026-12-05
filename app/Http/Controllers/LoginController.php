<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        if ($akun?->diblokir_pada) {
            return $this->diblokir();
        }

        if (Auth::attempt(['username' => $username, 'password' => $data['password']])) {
            DB::table('users')->where('id', $akun->id)->update(['percobaan_gagal' => 0]);
            $request->session()->regenerate();

            // HR Admin langsung ke portal HR, karyawan ke dashboard biasa.
            if (EnsureHr::adalahHr(Auth::user())) {
                return redirect()->route('hr.dashboard');
            }

            return redirect()->intended(route('dashboard'));
        }

        $pesan = 'Gagal masuk. Periksa kembali username dan kata sandi.';
        if ($akun) {
            DB::table('users')->where('id', $akun->id)->increment('percobaan_gagal');
            $gagal = DB::table('users')->where('id', $akun->id)->value('percobaan_gagal');
            if ($gagal >= self::BATAS) {
                DB::table('users')->where('id', $akun->id)->update(['diblokir_pada' => now()]);

                return $this->diblokir();
            }
            $pesan .= ' Sisa percobaan: '.(self::BATAS - $gagal).'.';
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
        return back()->withErrors(['login' => 'Akun diblokir. Silakan hubungi HRD.'])->onlyInput('username');
    }
}
