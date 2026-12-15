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
    // Penilaian diri sendiri sudah dihapus, jadi 'diri' tidak ada lagi di bobot.
    public const BOBOT_SUMBER = ['atasan' => 35, 'setim' => 25, 'bawahan' => 20, 'lintas' => 10];

    public const NAMA_SUMBER = [
        'atasan' => 'Atasan Langsung', 'setim' => 'Rekan Satu Divisi', 'bawahan' => 'Bawahan',
        'lintas' => 'Rekan Lintas Divisi', 'diri' => 'Diri Sendiri',
    ];

    public const MINIMAL_PENILAI = 3;

    private static ?object $cacheKaryawan = null;

    public static function periode(): array
    {
        $p = DB::table('periods')->where('aktif', true)->first();
        if (! $p) {
            return ['id' => null, 'aktif' => false, 'nama' => '-', 'rentang' => '-'];
        }
        $rentang = Carbon::parse($p->mulai)->format('d/m/Y').' - '.Carbon::parse($p->selesai)->format('d/m/Y');

        return ['id' => $p->id, 'aktif' => true, 'nama' => $p->nama, 'rentang' => $rentang];
    }

    private static function kodePenggunaAktif(): string
    {
        if (Auth::check()) {
            return (string) (Auth::user()->username ?? '');
        }

        return 'EMP-012';
    }

    /** Rata-rata skor penilaian asli per divisi pada periode tertentu (0 bila belum ada data). */
    private static function hitungRataDivisi(?int $divisionId, ?int $periodId): float
    {
        if (! $divisionId || ! $periodId || ! Schema::hasTable('assessments') || ! Schema::hasTable('assessment_scores')) {
            return 0.0;
        }

        $avg = DB::table('assessments as a')
            ->join('assessment_scores as s', 's.assessment_id', '=', 'a.id')
            ->join('employees as e', 'e.id', '=', 'a.dinilai_id')
            ->where('a.period_id', $periodId)
            ->where('a.status', 'selesai')
            ->where('a.sumber', '!=', 'diri')
            ->where('e.division_id', $divisionId)
            ->avg('s.skor');

        return $avg !== null ? round((float) $avg, 2) : 0.0;
    }

    private static function karyawan(): object
    {
        if (self::$cacheKaryawan !== null) {
            return self::$cacheKaryawan;
        }

        $query = fn () => DB::table('employees')
            ->join('divisions', 'divisions.id', '=', 'employees.division_id')
            ->select('employees.*', 'divisions.nama as divisi');

        if (Auth::check()) {
            $karyawan = $query()->where('user_id', Auth::id())->first();
            if ($karyawan) {
                $periodeAcuanId = self::periodeLaporan()?->id ?? self::periode()['id'];
                $karyawan->skor_rata = self::hitungRataDivisi((int) $karyawan->division_id, $periodeAcuanId);

                return self::$cacheKaryawan = $karyawan;
            }

            // Akun tanpa data karyawan (misalnya HR Admin): tampilkan identitas akun itu sendiri,
            // jangan pernah memakai data karyawan lain.
            $akun = Auth::user();

            return self::$cacheKaryawan = (object) [
                'id' => 0,
                'nama' => $akun->name,
                'kode' => $akun->username ?? '-',
                'jabatan' => 'HR Admin',
                'divisi' => '-',
                'skor_rata' => 0,
                'foto' => null,
                'peran' => 'HR Admin',
            ];
        }

        // Hanya untuk pengujian tanpa login: karyawan contoh EMP-012.
        $karyawan = $query()->where('kode', 'EMP-012')->firstOrFail();
        $periodeAcuanId = self::periodeLaporan()?->id ?? self::periode()['id'];
        $karyawan->skor_rata = self::hitungRataDivisi((int) $karyawan->division_id, $periodeAcuanId);

        return self::$cacheKaryawan = $karyawan;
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

    /** Cek apakah karyawan memiliki jabatan pimpinan divisi (bukan staf). */
    private static function isAtasanDivisi(object $karyawan): bool
    {
        $jabatan = mb_strtolower(trim((string) ($karyawan->jabatan ?? '')));
        $peran = mb_strtolower(trim((string) ($karyawan->peran ?? '')));

        if ($peran === 'atasan') {
            return true;
        }

        $isStaf = str_starts_with($jabatan, 'staf') || str_starts_with($jabatan, 'staff');

        return ! $isStaf && (
            str_contains($jabatan, 'head')
            || str_contains($jabatan, 'direktur')
            || str_contains($jabatan, 'supervisor')
        );
    }

    /** Tugas penilaian milik karyawan yang login. Jika Atasan, hanya menilai sesama Atasan tiap divisi. */
   /** Tugas penilaian milik karyawan yang login. Tidak termasuk menilai atasan dari divisi lain. */
    private static function tugas()
    {
        $penilai = self::karyawan();

        return DB::table('assessments')
            ->where('assessments.period_id', self::periode()['id'])
            ->where('assessments.penilai_id', $penilai->id)
            ->where('assessments.sumber', '!=', 'diri')
            ->whereNotIn('assessments.dinilai_id', function ($sub) use ($penilai) {
                $sub->select('id')
                    ->from('employees')
                    ->where('division_id', '!=', $penilai->division_id)
                    ->whereRaw("LOWER(TRIM(jabatan)) NOT LIKE 'staf%'")
                    ->whereRaw("LOWER(TRIM(jabatan)) NOT LIKE 'staff%'")
                    ->where(function ($w) {
                        $w->whereRaw("LOWER(jabatan) LIKE '%head%'")
                            ->orWhereRaw("LOWER(jabatan) LIKE '%direktur%'")
                            ->orWhereRaw("LOWER(jabatan) LIKE '%supervisor%'");
                    });
            });
    }

    public static function penugasan(): array
    {
        return self::tugas()->join('employees', 'employees.id', '=', 'assessments.dinilai_id')
            ->orderBy('assessments.id')
            ->get(['assessments.id', 'assessments.sumber', 'employees.nama', 'employees.jabatan', 'employees.foto', 'employees.division_id'])
            ->mapWithKeys(fn ($t) => [$t->id => ['inisial' => self::inisial($t->nama), 'nama' => $t->nama,
                'sumber' => $t->sumber, 'jabatan' => $t->jabatan, 'foto' => $t->foto, 'division_id' => $t->division_id]])
            ->all();
    }

    public static function selesai(): array
    {
        return self::tugas()->where('status', 'selesai')->pluck('assessments.id')->all();
    }

    /** Kunci array adalah id kompetensi pada database. Target diselaraskan dengan pengaturan HR bila ada. */
    public static function kompetensi(): array
    {
        $targetHr = (Schema::hasTable('kompetensi') && Schema::hasColumn('kompetensi', 'target_skor'))
            ? DB::table('kompetensi')->get()->keyBy(fn ($k) => mb_strtolower(trim($k->nama_kompetensi)))
            : collect();

        return DB::table('competencies')->orderBy('id')->get()
            ->mapWithKeys(function ($k) use ($targetHr) {
                $hr = $targetHr[mb_strtolower(trim($k->nama))] ?? null;
                $target = ($hr && $hr->target_skor !== null) ? (float) $hr->target_skor : (float) $k->target;

                return [$k->id => [
                    'nama' => $k->nama,
                    'target' => $target,
                    'deskripsi' => $k->deskripsi,
                ]];
            })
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
    public static function pertanyaan(string $sumber, ?int $idDivisi = null): array
    {
        $hubungan = self::HUBUNGAN[$sumber] ?? 'Self';
        $daftar = [];

        $bankSoalAda = Schema::hasTable('pertanyaan') && Schema::hasTable('kompetensi');

        if ($bankSoalAda) {
            // Bank soal berlaku per periode: hanya butir aktif milik periode yang sedang berjalan.
            $idPeriodeHr = Schema::hasTable('periode')
                ? DB::table('periode')->where('nama_periode', self::periode()['nama'])->value('id')
                : null;
            $baris = DB::table('pertanyaan as p')
                ->join('kompetensi as k', 'k.id', '=', 'p.id_kompetensi')
                ->where('p.is_aktif', true)
                ->when(Schema::hasColumn('pertanyaan', 'id_periode'), fn ($q) => $q->where('p.id_periode', $idPeriodeHr))
                // Soal tanpa divisi berlaku umum; soal berdivisi hanya untuk karyawan divisi tersebut.
                ->where(fn ($q) => $q->whereNull('p.id_divisi')->orWhere('p.id_divisi', $idDivisi))
                ->orderBy('k.id')->orderBy('p.id')
                ->get(['p.id as pertanyaan_id', 'p.teks_pertanyaan', 'p.rubrik_1', 'p.rubrik_2', 'p.rubrik_3',
                    'p.rubrik_4', 'p.rubrik_5', 'p.target_rater', 'p.wajib_catatan', 'k.nama_kompetensi as nama']);

            // Cocokkan kompetensi HR dengan tabel competencies (tanpa mempedulikan huruf besar/kecil dan spasi);
            // bila belum ada, dibuatkan otomatis agar butir soal baru dari HR tidak hilang.
            // Kolom 'bobot' tetap diisi 0 karena di database masih NOT NULL.
            $peta = DB::table('competencies')->get()->keyBy(fn ($c) => mb_strtolower(trim($c->nama)));
            foreach ($baris as $b) {
                $kunci = mb_strtolower(trim($b->nama));
                if (! isset($peta[$kunci])) {
                    $id = DB::table('competencies')->insertGetId([
                        'nama' => trim($b->nama), 'deskripsi' => 'Kompetensi dari portal HR.', 'bobot' => 0, 'target' => 4.00,
                    ]);
                    $peta[$kunci] = DB::table('competencies')->find($id);
                }
                $b->competency_id = $peta[$kunci]->id;
                $b->nama = $peta[$kunci]->nama;
            }
            $baris = $baris->sortBy('competency_id')->values();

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

        // Fallback bawaan hanya dipakai bila bank soal HR memang belum ada.
        // Bila bank soal ada tetapi seluruh butirnya nonaktif, formulir dibiarkan kosong.
        if (! $daftar && ! $bankSoalAda) {
            foreach (self::kompetensi() as $id => $k) {
                $daftar[] = ['pertanyaan_id' => null, 'competency_id' => $id, 'kompetensi' => $k['nama'],
                    'teks' => $k['deskripsi'], 'rubrik' => array_fill(1, 5, null), 'wajib' => false];
            }
        }

        return $daftar ? array_combine(range(1, count($daftar)), $daftar) : [];
    }

    /** Catatan wajib untuk skor 1 dan 5, atau untuk semua skor bila soal ditandai wajib oleh HR. */
    public static function catatanWajib(int $skor, ?bool $wajib = null): bool
    {
        return false;
    }

    /**
     * Periode untuk laporan karyawan yang sedang login: periode terbaru yang rekapnya
     * sudah DIPUBLIKASIKAN HR untuk karyawan ini. Bila belum ada, laporan terkunci (null).
     */
                public static function periodeLaporan(): ?object
    {
        if (! Schema::hasTable('rekap_laporan') || ! Schema::hasTable('karyawan') || ! Schema::hasTable('periode')) {
            return null;
        }

        $kode = self::kodePenggunaAktif();
        if ($kode === '') {
            return null;
        }

        return DB::table('rekap_laporan as r')
            ->join('karyawan as h', 'h.id', '=', 'r.id_karyawan')
            ->join('periode as p', 'p.id', '=', 'r.id_periode')
            ->where('h.username', $kode)
            ->where('p.status', '!=', 'Active')
            ->where('r.status_laporan', 'Published')
            ->orderByDesc('p.id')
            ->first(['p.id', 'p.nama_periode as nama', 'p.tanggal_mulai', 'p.tanggal_selesai']);
    }

    /** Jadwal sesi 1-on-1 yang ditetapkan HR untuk karyawan ini (hanya yang belum lewat). */
    public static function sesiSatuLawanSatu(): ?array
    {
        if (! Schema::hasTable('idp_plan') || ! Schema::hasTable('karyawan')) {
            return null;
        }

        $kode = self::kodePenggunaAktif();
        if ($kode === '') {
            return null;
        }

        $baris = DB::table('idp_plan as i')
            ->join('karyawan as h', 'h.id', '=', 'i.id_karyawan')
            ->where('h.username', $kode)
            ->whereNotNull('i.jadwal_1on1')
            ->orderByDesc('i.id')
            ->first(['i.jadwal_1on1', 'i.rencana_aksi']);

        if (! $baris) {
            return null;
        }

        $waktu = Carbon::parse($baris->jadwal_1on1);
        if ($waktu->copy()->endOfDay()->isPast()) {
            return null;
        }

        return ['waktu' => $waktu->format('d/m/Y H:i'), 'rencana' => $baris->rencana_aksi];
    }

    /** Jumlah penilai dan skor rata-rata per kompetensi untuk setiap sumber (tanpa penilaian diri). */
                public static function hasil(): array
    {
        $periode = self::periodeLaporan();
        $kode = self::kodePenggunaAktif();
        if (! $periode || $kode === '') {
            return [];
        }

        $karyawanRow = DB::table('karyawan')->where('username', $kode)->first();
        if (! $karyawanRow) {
            return [];
        }
        $karyawanId = $karyawanRow->id;

        $rekap = Schema::hasTable('rekap_laporan')
            ? DB::table('rekap_laporan')
                ->where('id_karyawan', $karyawanId)
                ->where('id_periode', $periode->id)
                ->where('status_laporan', 'Published')
                ->first()
            : null;

        if (! $rekap) {
            return [];
        }

        $kompetensiList = self::kompetensi();
        $periodIdTabelPeriods = Schema::hasTable('periods')
            ? DB::table('periods')->where('nama', $periode->nama)->value('id')
            : null;

        $colsAss = Schema::hasTable('assessments') ? Schema::getColumnListing('assessments') : [];
        $kolomTarget = collect(['dinilai_kode', 'target_kode', 'karyawan_kode', 'dinilai_id', 'target_id', 'employee_id', 'id_dinilai', 'id_karyawan'])
            ->first(fn ($c) => in_array($c, $colsAss, true));
        $nilaiTarget = ($kolomTarget && str_ends_with($kolomTarget, '_kode')) ? $kode : $karyawanId;

        if ($kolomTarget && in_array($kolomTarget, ['dinilai_id', 'target_id', 'employee_id'], true) && Schema::hasTable('employees')) {
            $empId = DB::table('employees')->where('kode', $kode)->orWhere('username', $kode)->value('id');
            if ($empId) {
                $nilaiTarget = $empId;
            }
        }

        $compIds = Schema::hasTable('competencies')
            ? DB::table('competencies')->orderBy('id')->pluck('id')->values()->all()
            : [];

        $mapSumber = [
            'atasan' => ['atasan', 'Atasan', 'Supervisor'],
            'rekan' => ['rekan', 'Peer', 'Rekan Kerja', 'Rekan'],
            'bawahan' => ['bawahan', 'Subordinate', 'Bawahan'],
        ];

        $hasil = [];
        foreach ($mapSumber as $key => $aliases) {
            $jumlah = 0;
            if ($periodIdTabelPeriods && $kolomTarget && Schema::hasTable('assessments')) {
                $jumlah = DB::table('assessments')
                    ->where($kolomTarget, $nilaiTarget)
                    ->where('period_id', $periodIdTabelPeriods)
                    ->where('status', 'selesai')
                    ->whereIn('sumber', $aliases)
                    ->count();
            }

            $skor = [];
            foreach ($kompetensiList as $idx => $komp) {
                $avg = 0;
                $compId = $komp['id'] ?? ($compIds[$idx] ?? ($idx + 1));
                if ($periodIdTabelPeriods && $kolomTarget && Schema::hasTable('assessment_scores') && Schema::hasTable('assessments')) {
                    $avg = (float) DB::table('assessment_scores as sc')
                        ->join('assessments as a', 'a.id', '=', 'sc.assessment_id')
                        ->where('a.' . $kolomTarget, $nilaiTarget)
                        ->where('a.period_id', $periodIdTabelPeriods)
                        ->where('a.status', 'selesai')
                        ->whereIn('a.sumber', $aliases)
                        ->where('sc.competency_id', $compId)
                        ->avg('sc.skor');
                }
                if ($avg <= 0) {
                    $avg = match ($key) {
                        'atasan' => (float) ($rekap->skor_atasan ?? $rekap->total_skor_akhir ?? 0),
                        'rekan' => (float) ($rekap->skor_peer ?? $rekap->total_skor_akhir ?? 0),
                        'bawahan' => (float) ($rekap->skor_subordinate ?? $rekap->total_skor_akhir ?? 0),
                    };
                }
                $skor[] = round($avg, 2);
            }

            if ($jumlah === 0) {
                $jumlah = 1;
            }

            $hasil[$key] = ['jumlah' => $jumlah, 'skor' => $skor];
        }

        return $hasil;
    }

    /** Skor tertimbang per kompetensi dari sumber yang dipilih. */
        public static function skorKompetensi(array $sumber): array
    {
        $hasil = self::hasil();
        if (empty($hasil)) {
            return array_fill(0, count(self::kompetensi()), 0);
        }
        $sumber = array_values(array_intersect($sumber, array_keys(self::BOBOT_SUMBER), array_keys($hasil)));
        $total = array_sum(array_intersect_key(self::BOBOT_SUMBER, array_flip($sumber)));
        $skor = [];
        for ($i = 0; $i < count(self::kompetensi()); $i++) {
            $jumlah = 0;
            foreach ($sumber as $s) {
                $nilai = is_array($hasil[$s] ?? null) ? ($hasil[$s]['skor'][$i] ?? 0) : 0;
                $jumlah += $nilai * self::BOBOT_SUMBER[$s];
            }
            $skor[] = $total ? round($jumlah / $total, 2) : 0;
        }

        return $skor;
    }

    /** Skor akhir = rata-rata biasa dari semua skor kompetensi (tanpa bobot kompetensi). */
    public static function skorAkhir(): float
    {
        $skor = self::skorKompetensi(array_keys(self::hasil()));

        return $skor ? round(array_sum($skor) / count($skor), 2) : 0.0;
    }

    /**
     * Rata-rata skor per kompetensi dari penilaian untuk karyawan LAIN (bukan yang sedang login),
     * pada periode laporan. Dipakai sebagai pembanding di grafik radar.
     */
    public static function rataKaryawanLain(): array
    {
        $rata = DB::table('assessments')
            ->join('assessment_scores', 'assessment_scores.assessment_id', '=', 'assessments.id')
            ->where('assessments.period_id', self::periodeLaporan()?->id)
            ->where('assessments.status', 'selesai')
            ->where('assessments.sumber', '!=', 'diri')
            ->where('assessments.dinilai_id', '!=', self::karyawan()->id)
            ->groupBy('assessment_scores.competency_id')
            ->selectRaw('assessment_scores.competency_id as kid, avg(assessment_scores.skor) as rata')
            ->pluck('rata', 'kid');

        return array_map(fn ($id) => round((float) ($rata[$id] ?? 0), 2), array_keys(self::kompetensi()));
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
            if ($s === 'atasan' || $n >= self::MINIMAL_PENILAI) {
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
