<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Satu soal teknis berbeda per divisi, untuk periode yang belum ditutup. Aman dijalankan ulang. */
class PertanyaanTeknisSeeder extends Seeder
{
    public function run(): void
    {
        $bank = [
            'Business' => ['Bagaimana karyawan menganalisis peluang pasar dan mengembangkan hubungan dengan klien?', [
                'Tidak mengenali kebutuhan pasar maupun klien.',
                'Mengenali kebutuhan klien dengan bantuan rekan.',
                'Menganalisis peluang dan menjaga hubungan klien sesuai target.',
                'Menemukan peluang baru dan memperluas kerja sama klien.',
                'Menyusun strategi bisnis yang menjadi acuan tim.',
            ]],
            'Operations' => ['Bagaimana karyawan menjalankan proses operasional dan menangani kendala di lapangan?', [
                'Sering mengabaikan SOP sehingga proses terhambat.',
                'Mengikuti SOP dengan pengawasan.',
                'Menjalankan proses sesuai SOP dan mengatasi kendala rutin.',
                'Mencegah kendala dan meningkatkan efisiensi proses.',
                'Merancang perbaikan proses yang diterapkan tim.',
            ]],
            'Finance Accounting & Tax' => ['Bagaimana ketepatan karyawan dalam pencatatan keuangan, pelaporan, dan kewajiban pajak?', [
                'Pencatatan sering salah dan laporan terlambat.',
                'Pencatatan cukup, tetapi sering perlu dikoreksi.',
                'Menyusun laporan dan memenuhi pajak dengan akurat dan tepat waktu.',
                'Mendeteksi selisih serta risiko pajak sebelum menjadi masalah.',
                'Menjadi rujukan akuntansi dan pajak serta memperkuat kontrol keuangan.',
            ]],
            'IT Developer' => ['Bagaimana karyawan menulis kode, menguji, dan menyelesaikan bug pada aplikasi?', [
                'Kode sering gagal dan sulit dipelihara.',
                'Menyelesaikan fitur sederhana dengan bimbingan.',
                'Menulis kode yang rapi, teruji, dan memperbaiki bug mandiri.',
                'Menyelesaikan masalah rumit dan memberi review kode yang berguna.',
                'Merancang arsitektur dan membimbing developer lain.',
            ]],
            'Product Manager' => ['Bagaimana karyawan menentukan prioritas produk berdasarkan kebutuhan pengguna dan data?', [
                'Prioritas tidak jelas dan mengabaikan kebutuhan pengguna.',
                'Menyusun prioritas dengan banyak arahan.',
                'Menyusun backlog dan roadmap berdasarkan kebutuhan pengguna.',
                'Memakai data untuk menyeimbangkan kebutuhan pengguna dan bisnis.',
                'Menetapkan visi produk yang berdampak dan diikuti lintas tim.',
            ]],
            'Legal & Compliance' => ['Bagaimana karyawan meninjau dokumen hukum dan memastikan kepatuhan terhadap regulasi?', [
                'Melewatkan risiko hukum yang mendasar.',
                'Meninjau dokumen sederhana dengan bimbingan.',
                'Meninjau kontrak dan memastikan kepatuhan sesuai standar.',
                'Mengantisipasi risiko dan memberi solusi hukum yang tepat.',
                'Menjadi rujukan regulasi dan membangun sistem kepatuhan.',
            ]],
        ];

        $kompetensi = DB::table('kompetensi')->where('jenis_kompetensi', 'Teknis')->orderBy('id')->value('id');
        $periode = DB::table('periode')->where('status', '!=', 'Closed')->pluck('id');

        if (! $kompetensi || $periode->isEmpty()) {
            $this->command?->warn('Tidak ada kompetensi Teknis atau periode yang belum ditutup.');

            return;
        }

        DB::transaction(function () use ($bank, $kompetensi, $periode) {
            foreach ($periode as $idPeriode) {
                foreach ($bank as $nama => [$teks, $rubrik]) {
                    $idDivisi = DB::table('divisi')->where('nama_divisi', $nama)->value('id');
                    if (! $idDivisi) {
                        $this->command?->warn("Divisi {$nama} tidak ditemukan.");

                        continue;
                    }

                    DB::table('pertanyaan')->updateOrInsert(
                        ['id_periode' => $idPeriode, 'id_divisi' => $idDivisi, 'teks_pertanyaan' => $teks],
                        [
                            'id_kompetensi' => $kompetensi,
                            'rubrik_1' => $rubrik[0], 'rubrik_2' => $rubrik[1], 'rubrik_3' => $rubrik[2],
                            'rubrik_4' => $rubrik[3], 'rubrik_5' => $rubrik[4],
                            'target_rater' => json_encode(['Self', 'Atasan', 'Rekan Setim', 'Bawahan', 'Lintas Divisi']),
                            'wajib_catatan' => false, 'is_aktif' => true,
                            'created_at' => now(), 'updated_at' => now(),
                        ]
                    );
                }

                // Soal teknis umum dinonaktifkan (tidak dihapus) agar tidak dobel.
                DB::table('pertanyaan')->where('id_periode', $idPeriode)->whereNull('id_divisi')
                    ->whereIn('id_kompetensi', DB::table('kompetensi')->where('jenis_kompetensi', 'Teknis')->pluck('id'))
                    ->update(['is_aktif' => false]);
            }
        });
    }
}
