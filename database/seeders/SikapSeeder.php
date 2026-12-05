<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
<<<<<<< HEAD
use Illuminate\Support\Facades\DB;

/** Data contoh: 6 divisi, masing-masing 5 karyawan (total 30). */
class SikapSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('employees')->exists()) {
            return;
        }

        DB::transaction(function () {
            // Karyawan pertama pada setiap divisi adalah atasan divisi.
            $data = [
                'Business' => [4.46, ['Dewi Anggraini', 'Rizky Abdulloh Firman Saputra Bin Al Haq', 'Fajar Nugroho', 'Maya Puspita', 'Hendra Wijaya']],
                'Operations' => [4.37, ['Agus Setiawan', 'Lestari Putri', 'Bayu Saputra', 'Rina Marlina', 'Dimas Prakoso']],
                'Finance Accounting & Tax' => [4.43, ['Sri Wahyuni', 'Teguh Santoso', 'Anisa Rahmawati', 'Yoga Permana', 'Fitri Handayani']],
                'IT Developer' => [4.51, ['Arif Hidayat', 'Reza Maulana', 'Putri Ayu', 'Ilham Ramadhan', 'Galih Pangestu']],
                'Product Manager' => [4.50, ['Budi Santoso', 'Nadia Kusuma', 'Siti Rahma', 'Andi Pratama', 'Kevin Wirawan']],
                'Legal & Compliance' => [4.45, ['Ratna Sari', 'Doni Kurniawan', 'Mega Lestari', 'Farhan Akbar', 'Intan Permata']],
            ];

            $id = [];
            $nomor = 1;
            foreach ($data as $divisi => [$rata, $daftar]) {
                $divisiId = DB::table('divisions')->insertGetId(['nama' => $divisi, 'skor_rata' => $rata]);
                $atasan = null;
                foreach ($daftar as $i => $nama) {
                    $id[$nama] = DB::table('employees')->insertGetId([
                        'kode' => sprintf('EMP-%03d', $nama === 'Nadia Kusuma' ? 12 : ($nomor === 12 ? 22 : $nomor)),
                        'nama' => $nama,
                        'jabatan' => ($i === 0 ? 'Head of ' : 'Staf ').$divisi,
                        'division_id' => $divisiId,
                        'atasan_id' => $atasan,
                    ]);
                    $atasan ??= $id[$nama];
                    $nomor++;
                }
            }

            $kompetensi = [
                ['Komunikasi', 15, 4.0, 'Menyampaikan informasi dengan jelas dan mendengarkan masukan secara terbuka.'],
                ['Kolaborasi', 15, 4.2, 'Bekerja sama secara efektif di dalam tim dan lintas divisi.'],
                ['Integritas', 20, 4.5, 'Bersikap jujur, bertanggung jawab, dan konsisten.'],
                ['Kualitas Kerja', 15, 4.0, 'Menghasilkan pekerjaan yang teliti, tepat waktu, dan sesuai standar.'],
                ['Kepemimpinan', 15, 4.2, 'Memberi arahan, mengambil keputusan, dan mendorong perkembangan orang lain.'],
                ['Kompetensi Teknis Divisi', 20, 4.3, 'Menguasai pengetahuan dan keterampilan teknis sesuai tugas divisi.'],
            ];
            $kompetensiId = [];
            foreach ($kompetensi as [$nama, $bobot, $target, $deskripsi]) {
                $kompetensiId[] = DB::table('competencies')->insertGetId(compact('nama', 'bobot', 'target', 'deskripsi'));
            }

            $lalu = DB::table('periods')->insertGetId(['nama' => 'Q2 2026', 'mulai' => '2026-08-01', 'selesai' => '2026-08-05', 'aktif' => false]);
            $kini = DB::table('periods')->insertGetId(['nama' => 'Q3 2026', 'mulai' => '2026-11-01', 'selesai' => '2026-11-05', 'aktif' => true]);

            $nadia = $id['Nadia Kusuma'];

            // Tugas Nadia pada periode aktif (belum diisi).
            $tugas = ['Nadia Kusuma' => 'diri', 'Budi Santoso' => 'atasan', 'Siti Rahma' => 'setim', 'Andi Pratama' => 'setim',
                'Lestari Putri' => 'lintas', 'Rizky Abdulloh Firman Saputra Bin Al Haq' => 'lintas'];
            foreach ($tugas as $nama => $sumber) {
                DB::table('assessments')->insert(['period_id' => $kini, 'penilai_id' => $nadia, 'dinilai_id' => $id[$nama],
                    'sumber' => $sumber, 'created_at' => now(), 'updated_at' => now()]);
            }

            // Hasil periode sebelumnya untuk halaman Laporan.
            $penilai = [
                ['Nadia Kusuma', 'diri', [4, 4, 5, 4, 4, 4], null],
                ['Budi Santoso', 'atasan', [4, 5, 5, 4, 4, 5], 'Memiliki inisiatif tinggi dalam menyelesaikan kendala tim.'],
                ['Siti Rahma', 'setim', [4, 5, 5, 4, 4, 5], 'Komunikasi dan kolaborasi sangat baik.'],
                ['Andi Pratama', 'setim', [4, 4, 5, 4, 3, 4], 'Sabar dalam membimbing anggota tim.'],
                ['Lestari Putri', 'lintas', [5, 5, 5, 4, 4, 4], 'Responsif saat bekerja sama lintas divisi.'],
                ['Doni Kurniawan', 'lintas', [4, 4, 4, 4, 4, 5], 'Pendelegasian tugas masih dapat ditingkatkan.'],
            ];
            foreach ($penilai as [$nama, $sumber, $skor, $saran]) {
                $asesmen = DB::table('assessments')->insertGetId(['period_id' => $lalu, 'penilai_id' => $id[$nama], 'dinilai_id' => $nadia,
                    'sumber' => $sumber, 'status' => 'selesai', 'saran' => $saran, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($kompetensiId as $i => $k) {
                    DB::table('assessment_scores')->insert(['assessment_id' => $asesmen, 'competency_id' => $k,
                        'skor' => $skor[$i], 'catatan' => 'Data contoh.']);
                }
            }

            DB::table('development_plans')->insert([
                ['employee_id' => $nadia, 'period_id' => $lalu, 'judul' => 'Pelatihan Kepemimpinan', 'prioritas' => 'Tinggi', 'isi' => 'Mengikuti pelatihan dan memimpin satu proyek lintas divisi.'],
                ['employee_id' => $nadia, 'period_id' => $lalu, 'judul' => 'Berbagi Pengetahuan', 'prioritas' => 'Sedang', 'isi' => 'Mengadakan sesi berbagi pengetahuan secara rutin.'],
            ]);
        });
=======

class SikapSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
>>>>>>> origin/main
    }
}
