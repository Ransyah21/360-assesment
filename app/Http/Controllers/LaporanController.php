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
        $periodeId = DataSikap::periodeLaporan()?->id;

        return view('laporan', [
            'skorAkhir' => DataSikap::skorAkhir(),
            'rataDivisi' => (float) DB::table('assessment_scores as s')
                ->join('assessments as a', 'a.id', '=', 's.assessment_id')
                ->join('employees as e', 'e.id', '=', 'a.dinilai_id')
                ->join('divisions as d', 'd.id', '=', 'e.division_id')
                ->where('d.nama', $pengguna['divisi'])
                ->where('a.period_id', $periodeId)->avg('s.skor'),
            'perspektif' => DataSikap::perspektif(),
            'radar' => [
                'labels' => $nama,
                'lain' => DataSikap::skorKompetensi(['atasan', 'setim', 'lintas']),
                'diri' => DataSikap::skorKompetensi(['diri']),
            ],
            'idp' => DB::table('development_plans')
                ->where('employee_id', $pengguna['id_karyawan'])
                ->where('period_id', $periodeId)
                ->get()->map(fn ($r) => (array) $r)->all(),
            // Diacak dan tanpa nama agar penilai tetap anonim.
            'komentar' => DB::table('assessments')
                ->where('dinilai_id', $pengguna['id_karyawan'])
                ->where('period_id', $periodeId)
                ->where('sumber', '!=', 'diri')->whereNotNull('saran')
                ->inRandomOrder()->pluck('saran')->all(),
        ]);
    }
}