<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengambilan data SIKAP dari database. Rumus bobot masih sementara.
 */
class DataSikap
{
    public const BOBOT_SUMBER = ['atasan' => 35, 'setim' => 25, 'bawahan' => 20, 'lintas' => 10, 'diri' => 10];

    public const NAMA_SUMBER = [
        'atasan' => 'Atasan Langsung', 'setim' => 'Rekan Satu Divisi', 'bawahan' => 'Bawahan',
        'lintas' => 'Rekan Lintas Divisi', 'diri' => 'Diri Sendiri',
    ];

    public const MINIMAL_PENILAI = 3;

    public static function periode(): array
    {
        $p = DB::table('periods')->where('aktif', true)->first();
        if (! $p) {
            return ['id' => null, 'aktif' => false, 'nama' => '-', 'rentang' => '-'];
        }
        $rentang = Carbon::parse($p->mulai)->format('d/m/Y').' - '.Carbon::parse($p->selesai)->format('d/m/Y');

        return ['id' => $p->id, 'aktif' => true, 'nama' => $p->nama, 'rentang' => $rentang];
    }

    private static function karyawan(): object
    {
        $query = fn () => DB::table('employees')->join('divisions', 'divisions.id', '=', 'employees.division_id')
            ->select('employees.*', 'divisions.nama as divisi', 'divisions.skor_rata');

        if (Auth::check()) {
            $karyawan = $query()->where('user_id', Auth::id())->first();
            if ($karyawan) {
                return $karyawan;
            }

            // Akun tanpa data karyawan (misalnya HR Admin): tampilkan identitas akun itu sendiri,
            // jangan pernah memakai data karyawan lain.
            $akun = Auth::user();

            return (object) ['id' => 0, 'nama' => $akun->name, 'kode' => $akun->username ?? '-', 'jabatan' => 'HR Admin',
                'divisi' => '-', 'skor_rata' => 0, 'foto' => null, 'peran' => 'HR Admin'];
        }

        // Hanya untuk pengujian tanpa login: karyawan contoh EMP-012.
        return $query()->where('kode', 'EMP-012')->firstOrFail();
    }

    private static function inisial(string $nama): string
    {
        return strtoupper(implode('', array_map(fn ($k) => $k[0], array_slice(explode(' ', $nama), 0, 2))));
    }

    public static function pengguna(): array
    {
        $k = self::karyawan();

        return ['id_karyawan' => $k->id, 'inisial' => self::inisial($k->nama), 'nama' => $k->nama, 'peran' => $k->peran ?? 'Karyawan', 'foto' => $k->foto ?? null,
            'id' => $k->kode, 'jabatan' => $k->jabatan, 'divisi' => $k->divisi, 'rata_divisi' => (float) $k->skor_rata];
    }

    private static function tugas()
    {
           return DB::table('assessments')->where('period_id', self::periode()['id'])->where('penilai_id', self::karyawan()->id)
            ->where('assessments.sumber', '!=', 'diri');
    }

    public static function penugasan(): array
    {
        return self::tugas()->join('employees', 'employees.id', '=', 'assessments.dinilai_id')
            ->orderBy('assessments.id')
            ->get(['assessments.id', 'assessments.sumber', 'employees.nama', 'employees.jabatan', 'employees.foto'])
            ->mapWithKeys(fn ($t) => [$t->id => ['inisial' => self::inisial($t->nama), 'nama' => $t->nama,
                'sumber' => $t->sumber, 'jabatan' => $t->jabatan, 'foto' => $t->foto]])
            ->all();
    }

    public static function selesai(): array
    {
        return self::tugas()->where('status', 'selesai')->pluck('id')->all();
    }

    /** Kunci array adalah id kompetensi pada database. */
    public static function kompetensi(): array
    {
        return DB::table('competencies')->orderBy('id')->get()
            ->mapWithKeys(fn ($k) => [$k->id => ['nama' => $k->nama, 'bobot' => $k->bobot,
                'target' => (float) $k->target, 'deskripsi' => $k->deskripsi]])
            ->all();
    }

    public static function level(): array
    {
        return [1 => 'Sangat Kurang', 2 => 'Berkembang', 3 => 'Memenuhi Standar', 4 => 'Melampaui Standar', 5 => 'Ahli / Teladan'];
    }

    /** Nama hubungan penilai pada bank soal HR (kolom target_rater). */
    public const HUBUNGAN = [
        'diri' => 'Self', 'atasan' => 'Atasan', 'setim' => 'Rekan Setim', 'bawahan' => 'Bawahan', 'lintas' => 'Lintas Divisi',
    ];

    /**
     * Butir soal untuk satu penugasan, berdasarkan bank soal HR (tabel pertanyaan).
     * Hanya soal aktif yang ditujukan bagi posisi penilai tersebut. Kunci array 1..N.
     * Jika bank soal kosong, dipakai satu butir per kompetensi sebagai cadangan.
     */
    public static function pertanyaan(string $sumber): array
    {
        $hubungan = self::HUBUNGAN[$sumber] ?? 'Self';
        $daftar = [];

        if (Schema::hasTable('pertanyaan') && Schema::hasTable('kompetensi')) {
            $baris = DB::table('pertanyaan as p')
                ->join('kompetensi as k', 'k.id', '=', 'p.id_kompetensi')
                ->join('competencies as c', 'c.nama', '=', 'k.nama_kompetensi')
                ->join('periode as pr', 'pr.id', '=', 'p.id_periode')
                ->where('p.is_aktif', true)
                ->where('pr.nama_periode', self::periode()['nama'])
                ->orderBy('c.id')->orderBy('p.id')
                ->get(['p.id as pertanyaan_id', 'p.teks_pertanyaan', 'p.rubrik_1', 'p.rubrik_2', 'p.rubrik_3',
                    'p.rubrik_4', 'p.rubrik_5', 'p.target_rater', 'p.wajib_catatan', 'c.id as competency_id', 'c.nama']);

            foreach ($baris as $b) {
                $sasaran = json_decode($b->target_rater ?? '[]', true) ?: [];
                if ($sasaran && ! in_array($hubungan, $sasaran, true)) {
                    continue;
                }
                $daftar[] = [
                    'pertanyaan_id' => $b->pertanyaan_id, 'competency_id' => $b->competency_id,
                    'kompetensi' => $b->nama, 'teks' => $b->teks_pertanyaan,
                    'rubrik' => [1 => $b->rubrik_1, 2 => $b->rubrik_2, 3 => $b->rubrik_3, 4 => $b->rubrik_4, 5 => $b->rubrik_5],
                    'wajib' => (bool) $b->wajib_catatan,
                ];
            }
        }

        return $daftar ? array_combine(range(1, count($daftar)), $daftar) : [];
    }

    /** Periode terakhir yang sudah ditutup dan punya penilaian selesai, dipakai untuk laporan. */

    /** Catatan wajib untuk skor 1 dan 5, atau untuk semua skor bila soal ditandai wajib oleh HR. */
    public static function catatanWajib(?int $skor, bool $wajibSoal): bool
    {
        return $wajibSoal || in_array($skor, [1, 5], true);
    }

    /** Periode terakhir yang sudah ditutup, dipakai untuk laporan. */
    public static function periodeLaporan(): ?object
    {
        return DB::table('periods')->where('aktif', false)
            ->whereIn('id', DB::table('assessments')->where('status', 'selesai')->select('period_id'))->orderByDesc('selesai')->first();
    }

    /** Jumlah penilai dan skor rata-rata per kompetensi untuk setiap sumber. */
    public static function hasil(): array
    {
        $baris = DB::table('assessments')
            ->join('assessment_scores', 'assessment_scores.assessment_id', '=', 'assessments.id')
            ->where('period_id', self::periodeLaporan()?->id)
            ->where('dinilai_id', self::karyawan()->id)
            ->where('status', 'selesai')
            ->get(['assessments.id', 'sumber', 'competency_id', 'skor'])
            ->groupBy('sumber');

        $hasil = [];
        foreach (array_keys(self::BOBOT_SUMBER) as $s) {
            if (! isset($baris[$s])) {
                continue;
            }
            $hasil[$s] = [
                'jumlah' => $baris[$s]->unique('id')->count(),
                'skor' => array_map(fn ($k) => (float) $baris[$s]->where('competency_id', $k)->avg('skor'),
                    array_keys(self::kompetensi())),
            ];
        }

        return $hasil;
    }

    /** Skor tertimbang per kompetensi dari sumber yang dipilih. */
    public static function skorKompetensi(array $sumber): array
    {
        $hasil = self::hasil();
        $sumber = array_intersect($sumber, array_keys($hasil));
        $total = array_sum(array_intersect_key(self::BOBOT_SUMBER, array_flip($sumber)));
        $skor = [];
        for ($i = 0; $i < 6; $i++) {
            $jumlah = 0;
            foreach ($sumber as $s) {
                $jumlah += $hasil[$s]['skor'][$i] * self::BOBOT_SUMBER[$s];
            }
            $skor[] = $total ? round($jumlah / $total, 2) : 0;
        }

        return $skor;
    }

    public static function skorAkhir(): float
    {
        $skor = self::skorKompetensi(array_keys(self::hasil()));
        $total = 0;
        foreach (array_values(self::kompetensi()) as $i => $k) {
            $total += $skor[$i] * $k['bobot'] / 100;
        }

        return round($total, 2);
    }

    /**
     * Sumber rekan, bawahan, dan lintas divisi dengan penilai kurang dari 3
     * digabungkan menjadi "Rekan & Lainnya" agar identitas penilai terjaga.
     */
    public static function perspektif(): array
    {
        $hasil = self::hasil();
        $rata = fn ($s) => array_sum($hasil[$s]['skor']) / count($hasil[$s]['skor']);
        $tampil = [];
        $jumlah = 0;
        $nilai = 0;
        foreach (array_keys($hasil) as $s) {
            $n = $hasil[$s]['jumlah'];
            if (in_array($s, ['atasan', 'diri']) || $n >= self::MINIMAL_PENILAI) {
                $tampil[self::NAMA_SUMBER[$s]] = round($rata($s), 2);
            } else {
                $jumlah += $n;
                $nilai += $rata($s) * $n;
            }
        }
        if ($jumlah >= self::MINIMAL_PENILAI) {
            $tampil['Rekan & Lainnya'] = round($nilai / $jumlah, 2);
        }

        return $tampil;
    }
}
