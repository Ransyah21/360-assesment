<?php

namespace App\Http\Controllers;

use App\Support\DataSikap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenilaianController extends Controller
{
    public function index(Request $request)
    {
        $penugasan = DataSikap::penugasan();
        $selesai = DataSikap::selesai();
        $belum = array_values(array_diff(array_keys($penugasan), $selesai));
        $id = $request->integer('id');
        if (! in_array($id, $belum)) {
            $id = $belum[0] ?? null;
        }

        return view('penilaian', [
            'penugasan' => $penugasan,
            'selesai' => $selesai,
            'id' => $id,
            'kompetensi' => DataSikap::kompetensi(),
            'level' => DataSikap::level(),
            'namaSumber' => DataSikap::NAMA_SUMBER,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(DataSikap::periode()['aktif'], 403);

        $rules = [
            'penugasan' => ['required', Rule::in(array_keys(DataSikap::penugasan()))],
            'saran' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (array_keys(DataSikap::kompetensi()) as $no) {
            $rules["skor.$no"] = ['required', 'integer', 'between:1,5'];
            $rules["catatan.$no"] = ['required', 'string', 'max:2000'];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($data) {
            // Hanya tugas yang masih menunggu yang dapat diisi.
            $jumlah = DB::table('assessments')->where('id', $data['penugasan'])->where('status', 'menunggu')
                ->update(['status' => 'selesai', 'saran' => $data['saran'] ?? null, 'updated_at' => now()]);
            abort_if($jumlah === 0, 409, 'Penilaian ini sudah dikirim.');

            foreach (array_keys(DataSikap::kompetensi()) as $no) {
                DB::table('assessment_scores')->insert([
                    'assessment_id' => $data['penugasan'], 'competency_id' => $no,
                    'skor' => $data['skor'][$no], 'catatan' => $data['catatan'][$no],
                ]);
            }
        });

        return redirect()->route('penilaian')
            ->with('sukses', 'Penilaian berhasil dikirim.')
            ->with('terkirim', (int) $data['penugasan']);
    }
}
