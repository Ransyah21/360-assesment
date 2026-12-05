<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHr;
use App\Support\DataSikap;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        // Akun HR tidak punya data karyawan, arahkan ke portal HR.
        if (EnsureHr::adalahHr(Auth::user())) {
            return redirect()->route('hr.dashboard');
        }

        $penugasan = DataSikap::penugasan();
        $selesai = DataSikap::selesai();

        return view('dashboard', [
            'pengguna' => DataSikap::pengguna(),
            'penugasan' => $penugasan,
            'selesai' => $selesai,
            'progres' => count($penugasan) ? round(count($selesai) / count($penugasan) * 100) : 0,
            'namaSumber' => DataSikap::NAMA_SUMBER,
            'kompetensi' => DataSikap::kompetensi(),
        ]);
    }
}
