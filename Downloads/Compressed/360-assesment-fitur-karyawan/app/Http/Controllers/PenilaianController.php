<?php

namespace App\Http\Controllers;

use App\Support\DataSikap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'pertanyaan' => $id ? DataSikap::pertanyaan($penugasan[$id]['sumber'], $penugasan[$id]['division_id']) : [],
            'level' => DataSikap::level(),
            'namaSumber' => DataSikap::NAMA_SUMBER,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(DataSikap::periode()['aktif'], 403);

        $request->validate(['penugasan' => ['required', Rule::in(array_keys(DataSikap::penugasan()))]]);
        $idTugas = (int) $request->input('penugasan');
        $tugas = DataSikap::penugasan()[$idTugas];
        $daftar = DataSikap::pertanyaan($tugas['sumber'], $tugas['division_id']);
                abort_if(! $daftar, 422, 'Belum ada soal untuk penugasan ini.');

        abort_if(! $daftar, 422, 'Belum ada soal untuk penugasan ini.');

        // Pastikan soal tidak berubah sejak halaman dibuka (misalnya HR menyunting bank soal).
        $tanda = md5(json_encode(array_column($daftar, 'pertanyaan_id')));
        if (! hash_equals($tanda, (string) $request->input('tanda'))) {
            return back()->withErrors(['soal' => 'Daftar soal telah diperbarui. Muat ulang halaman, lalu isi kembali.']);
        }

        $rules = ['saran' => ['nullable', 'string', 'max:2000']];
        foreach (array_keys($daftar) as $no) {
            $rules["skor.$no"] = ['required', 'integer', 'between:1,5'];
            $rules["catatan.$no"] = ['nullable', 'string', 'max:2000'];
        }
        $data = $request->validate($rules);

        // Semua catatan/komentar per bintang bersifat opsional

        DB::transaction(function () use ($idTugas, $daftar, $data) {
            // Hanya tugas yang masih menunggu yang dapat diisi.
            $jumlah = DB::table('assessments')->where('id', $idTugas)->where('status', 'menunggu')
                ->update(['status' => 'selesai', 'saran' => $data['saran'] ?? null, 'updated_at' => now()]);
            abort_if($jumlah === 0, 409, 'Penilaian ini sudah dikirim.');

            foreach ($daftar as $no => $q) {
                DB::table('assessment_scores')->insert([
                    'assessment_id' => $idTugas, 'competency_id' => $q['competency_id'], 'pertanyaan_id' => $q['pertanyaan_id'],
                    'skor' => $data['skor'][$no], 'catatan' => trim((string) ($data['catatan'][$no] ?? '')),
                ]);
            }
        });

        $namaDinilai = DataSikap::penugasan()[$idTugas]['nama'] ?? 'rekan kerja';
        $sisaBelum = array_values(array_diff(array_keys(DataSikap::penugasan()), DataSikap::selesai()));
        $nextId = $sisaBelum[0] ?? null;

        return redirect()->route('penilaian', $nextId ? ['id' => $nextId] : [])
            ->with('success', 'Penilaian untuk ' . $namaDinilai . ' berhasil dikirim!' . ($nextId ? ' Lanjut ke rekan berikutnya.' : ' Seluruh penugasan Anda telah selesai.'))
            ->with('sukses', 'Penilaian berhasil dikirim.')
            ->with('terkirim', $idTugas);
    }
}
