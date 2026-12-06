<?php

namespace App\Http\Controllers;

use App\Support\DataSikap;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        $nama = array_column(DataSikap::kompetensi(), 'nama');
        $pengguna = DataSikap::pengguna();

        return view('laporan', [
            'skorAkhir' => DataSikap::skorAkhir(),
            'rataDivisi' => $pengguna['rata_divisi'],
            'perspektif' => DataSikap::perspektif(),
            'radar' => [
                'labels' => $nama,
                'lain' => DataSikap::skorKompetensi(['atasan', 'setim', 'lintas']),
                'diri' => DataSikap::skorKompetensi(['diri']),
            ],
            'idp' => DB::table('development_plans')
                ->where('employee_id', $pengguna['id_karyawan'])
                ->where('period_id', DataSikap::periodeLaporan()?->id)
                ->get()->map(fn ($r) => (array) $r)->all(),
            // Diacak dan tanpa nama agar penilai tetap anonim.
            'komentar' => DB::table('assessments')
                ->where('dinilai_id', $pengguna['id_karyawan'])
                ->where('period_id', DataSikap::periodeLaporan()?->id)
                ->where('sumber', '!=', 'diri')->whereNotNull('saran')
                ->inRandomOrder()->pluck('saran')->all(),
        ]);
    }
}
