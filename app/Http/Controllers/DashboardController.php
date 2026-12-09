<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHr;
use App\Support\DataSikap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        // Akun HR tidak punya data karyawan, arahkan ke portal HR.
        if (EnsureHr::adalahHr(Auth::user())) {
            return redirect()->route('hr.dashboard');
        }

        $penugasan = DataSikap::penugasan();
        $selesai = DataSikap::selesai();$belumSelesai = array_diff(array_keys($penugasan),$selesai);

        $pengingatHr = null;
        $periode = DataSikap::periode();
        if (
            $periode['aktif'] &&
            count($belumSelesai) > 0 &&
            Schema::hasTable('periods') &&
            Schema::hasColumn('periods', 'pengingat_terakhir')
        ) {
            $waktu = DB::table('periods')->where('id',$periode['id'])->value('pengingat_terakhir');
            if ($waktu) {$pengingatHr = [
                    'waktu' => Carbon::parse($waktu)->format('d/m/Y H:i'),
                    'sisa' => count($belumSelesai),
                    'tugas_pertama' => reset($belumSelesai),
                ];
            }
        }

                // Tahap timeline mengikuti status periode di portal HR.
        $periodeHr = DB::table('periode')->where('status', 'Active')->first() ?? DB::table('periode')->orderByDesc('id')->first();
        $tahapAktif = 1; // periode belum dibuka
        if ($periodeHr?->status === 'Active') {
            $tahapAktif = 2; // pengisian penilaian
        } elseif ($periodeHr && DB::table('penugasan')->where('id_periode', $periodeHr->id)->exists()) {
            $tahapAktif = DB::table('rekap_laporan')->where('id_periode', $periodeHr->id)->where('status_laporan', 'Published')->exists() ? 4 : 3;
        }

        return view('dashboard', [
            'tahapAktif' => $tahapAktif,
            'pengguna' => DataSikap::pengguna(),
            'penugasan' => $penugasan,
            'selesai' => $selesai,
            'progres' => count($penugasan) ? round(count($selesai) / count($penugasan) * 100) : 0,
            'namaSumber' => DataSikap::NAMA_SUMBER,
            'kompetensi' => DataSikap::kompetensi(),
            'pengingatHr' => $pengingatHr,
        ]);
    }
}
