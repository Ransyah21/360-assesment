<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bank soal awal (BARS) untuk 6 kompetensi. Isi masih berupa draf
 * dan perlu disesuaikan dengan kamus perilaku dari pemberi studi kasus.
 * Aman dijalankan berulang: soal yang sama tidak digandakan.
 */
class PertanyaanSeeder extends Seeder
{
    public function run(): void
    {
        $bank = [
            'Komunikasi' => ['Bagaimana karyawan menyampaikan informasi dan mendengarkan masukan rekan kerja?', [
                'Informasi sering tidak jelas dan masukan orang lain diabaikan.',
                'Informasi kadang jelas, tetapi perlu diingatkan untuk mendengarkan masukan.',
                'Menyampaikan informasi dengan jelas dan menerima masukan saat diminta.',
                'Menyampaikan informasi dengan jelas dan runtut, serta aktif meminta dan menanggapi masukan.',
                'Menjadi rujukan komunikasi di tim, menyesuaikan cara penyampaian dengan lawan bicara, dan menciptakan diskusi yang terbuka.',
            ]],
            'Kolaborasi' => ['Bagaimana karyawan bekerja sama dengan rekan satu tim dan divisi lain?', [
                'Cenderung bekerja sendiri dan menghindari kerja sama.',
                'Mau bekerja sama bila diminta, tetapi jarang berinisiatif membantu.',
                'Bekerja sama dengan baik dan memenuhi bagiannya dalam tim.',
                'Aktif membantu rekan dan menjembatani koordinasi dengan divisi lain.',
                'Membangun kerja sama lintas divisi, menyelesaikan konflik, dan meningkatkan kinerja tim.',
            ]],
            'Integritas' => ['Bagaimana karyawan menjaga kejujuran dan tanggung jawab atas pekerjaannya?', [
                'Menyembunyikan kesalahan atau melanggar aturan.',
                'Jujur pada hal besar, tetapi kurang bertanggung jawab atas kesalahan kecil.',
                'Jujur, mengikuti aturan, dan mengakui kesalahan.',
                'Konsisten jujur meskipun tidak diawasi dan menjaga kerahasiaan informasi.',
                'Menjadi teladan integritas dan berani mengingatkan pelanggaran dengan cara yang tepat.',
            ]],
            'Kualitas Kerja' => ['Bagaimana ketelitian dan ketepatan waktu hasil kerja karyawan?', [
                'Hasil kerja sering salah dan terlambat.',
                'Hasil kerja cukup, tetapi memerlukan banyak perbaikan atau sering mendekati tenggat.',
                'Hasil kerja teliti dan selesai tepat waktu sesuai standar.',
                'Hasil kerja konsisten melampaui standar dan jarang memerlukan revisi.',
                'Hasil kerja menjadi acuan kualitas dan ia memperbaiki cara kerja tim.',
            ]],
            'Kepemimpinan' => ['Bagaimana karyawan mengarahkan, mengambil keputusan, dan mendorong perkembangan orang lain?', [
                'Tidak memberi arahan dan menghindari pengambilan keputusan.',
                'Memberi arahan jika diminta, tetapi keputusan sering ditunda.',
                'Memberi arahan yang jelas dan mengambil keputusan dalam lingkup tugasnya.',
                'Mengambil keputusan yang tepat dan membimbing rekan untuk berkembang.',
                'Menginspirasi tim, mengambil keputusan sulit dengan bijak, dan menyiapkan calon penerus.',
            ]],
            'Kompetensi Teknis Divisi' => ['Bagaimana penguasaan pengetahuan dan keterampilan teknis karyawan sesuai tugas divisinya?', [
                'Belum menguasai dasar pekerjaan dan sering memerlukan bantuan.',
                'Menguasai dasar pekerjaan, tetapi masih memerlukan bimbingan pada tugas yang lebih rumit.',
                'Menguasai pekerjaan sesuai standar dan bekerja secara mandiri.',
                'Menguasai tugas yang rumit dan menyelesaikan masalah teknis tanpa bantuan.',
                'Ahli di bidangnya, menjadi tempat bertanya, dan mengembangkan cara kerja baru.',
            ]],
        ];

        $semuaSumber = json_encode(['Self', 'Atasan', 'Rekan Setim', 'Bawahan', 'Lintas Divisi']);

        DB::transaction(function () use ($bank, $semuaSumber) {
            foreach ($bank as $nama => [$teks, $rubrik]) {
                $idKompetensi = DB::table('kompetensi')->where('nama_kompetensi', $nama)->value('id');
                if (! $idKompetensi) {
                    continue; // kompetensi belum ada di database
                }

                DB::table('pertanyaan')->updateOrInsert(
                    ['id_kompetensi' => $idKompetensi, 'teks_pertanyaan' => $teks],
                    [
                        'rubrik_1' => $rubrik[0], 'rubrik_2' => $rubrik[1], 'rubrik_3' => $rubrik[2],
                        'rubrik_4' => $rubrik[3], 'rubrik_5' => $rubrik[4],
                        'target_rater' => $semuaSumber, 'wajib_catatan' => false, 'is_aktif' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]
                );
            }
        });
    }
}
