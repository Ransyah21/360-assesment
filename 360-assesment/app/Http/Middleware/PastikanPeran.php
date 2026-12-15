<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman berdasarkan peran pada tabel karyawan (hr_admin, atasan, karyawan).
 * Pemakaian: ->middleware(PastikanPeran::class.':hr_admin')
 */
class PastikanPeran
{
    public static function peranPengguna(?object $akun): ?string
    {
        if (! $akun || ! Schema::hasTable('karyawan')) {
            return $akun ? 'karyawan' : null;
        }

        return DB::table('karyawan')->where('username', $akun->username ?? '')->value('role');
    }

    public function handle(Request $request, Closure $next, string ...$diizinkan): Response
    {
        $peran = self::peranPengguna($request->user());

        if ($peran && in_array($peran, $diizinkan, true)) {
            return $next($request);
        }

        // Arahkan ke halaman yang sesuai peran, bukan menampilkan halaman yang bukan haknya.
        if ($peran === 'hr_admin') {
            return redirect('/hr/dashboard');
        }
        if ($peran) {
            return redirect()->route('dashboard');
        }

        abort(403, 'Akun ini tidak memiliki hak akses.');
    }
}
