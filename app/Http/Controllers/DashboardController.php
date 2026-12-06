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

        return view('dashboard', [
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
