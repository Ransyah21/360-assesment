<?php

namespace App\Http\Controllers;

use App\Support\DataSikap;

class DashboardController extends Controller
{
    public function index()
    {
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
