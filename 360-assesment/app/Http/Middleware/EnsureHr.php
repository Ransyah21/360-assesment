<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Hanya akun yang terdaftar sebagai hr_admin di tabel karyawan yang boleh masuk /hr/*. */
class EnsureHr
{
    /** Dipakai juga oleh LoginController dan DashboardController. */
    public static function adalahHr($user): bool
    {
        return $user && DB::table('karyawan')
            ->where('username', $user->username)
            ->where('role', 'hr_admin')
            ->exists();
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::adalahHr($request->user())) {
            abort(403, 'Halaman ini khusus HR Admin.');
        }

        return $next($request);
    }
}
