<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class HrPortalController extends Controller
{
    private function logAksi(string $aksi, string $detail): void
    {
        if (! Schema::hasTable('hr_audit_logs')) {
            return;
        }

        DB::table('hr_audit_logs')->insert([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'detail' => $detail,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncPeriodeKeEmployees(?object $periodeHr): ?int
    {
        if (! $periodeHr || ! Schema::hasTable('periods')) {
            return null;
        }

        $periodEmp = DB::table('periods')->where('nama', $periodeHr->nama_periode)->first();
        $aktif = $periodeHr->status === 'Active';

        if ($aktif) {
            DB::table('periods')->where('aktif', true)->update(['aktif' => false]);
        }

        if ($periodEmp) {
            DB::table('periods')->where('id', $periodEmp->id)->update([
                'mulai' => $periodeHr->tanggal_mulai,
                'selesai' => $periodeHr->tanggal_selesai,
                'aktif' => $aktif,
            ]);

            return $periodEmp->id;
        }

        return DB::table('periods')->insertGetId([
            'nama' => $periodeHr->nama_periode,
            'mulai' => $periodeHr->tanggal_mulai,
            'selesai' => $periodeHr->tanggal_selesai,
            'aktif' => $aktif,
        ]);
    }

    private function syncDariPortalKaryawan(): void
    {
        if (! Schema::hasTable('assessments') || ! Schema::hasTable('employees') || ! Schema::hasTable('periods')) {
            return;
        }

        $empKodeById = DB::table('employees')->pluck('kode', 'id');
        $hrIdByKode = DB::table('karyawan')->pluck('id', 'username');
        $hrPeriodeIdByNama = DB::table('periode')->pluck('id', 'nama_periode');
        $empPeriodeNamaById = DB::table('periods')->pluck('nama', 'id');

        $assessmentsSelesai = DB::table('assessments')
            ->where('status', 'selesai')
            ->get(['period_id', 'penilai_id', 'dinilai_id']);

        foreach ($assessmentsSelesai as $a) {
            $namaPeriode = $empPeriodeNamaById[$a->period_id] ?? null;
            $hrPeriodeId = $namaPeriode ? ($hrPeriodeIdByNama[$namaPeriode] ?? null) : null;
            $kodePenilai = $empKodeById[$a->penilai_id] ?? null;
            $kodeDinilai = $empKodeById[$a->dinilai_id] ?? null;
            $hrPenilaiId = $kodePenilai ? ($hrIdByKode[$kodePenilai] ?? null) : null;
            $hrDinilaiId = $kodeDinilai ? ($hrIdByKode[$kodeDinilai] ?? null) : null;

            if ($hrPeriodeId && $hrPenilaiId && $hrDinilaiId) {
                DB::table('penugasan')
                    ->where('id_periode', $hrPeriodeId)
                    ->where('id_penilai', $hrPenilaiId)
                    ->where('id_yang_dinilai', $hrDinilaiId)
                    ->where('status', '!=', 'Submitted')
                    ->update([
                        'status' => 'Submitted',
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Periode yang ditampilkan di portal HR: yang sedang aktif; bila sedang dikunci,
     * periode yang terakhir dikunci (bukan periode dengan id paling baru).
     */
    private function periodeTerkini(): ?object
    {
        return DB::table('periode')->where('status', 'Active')->first()
            ?? DB::table('periode')
                ->where('status', 'Closed')
                ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('penugasan')->whereColumn('penugasan.id_periode', 'periode.id'))
                ->orderByDesc('updated_at')
                ->first()
            ?? DB::table('periode')->orderByDesc('id')->first();
    }

    // 1. DASHBOARD HR & MANAJEMEN KARYAWAN
    public function dashboard(Request $request)
    {
        $this->syncDariPortalKaryawan();

        $periodeAktif = $this->periodeTerkini();
        $divisiList = DB::table('divisi')->orderBy('nama_divisi')->get();

        $search = $request->query('search');
        $filterDivisi = $request->query('divisi');

        $queryKaryawan = DB::table('karyawan as k')
            ->leftJoin('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->leftJoin('karyawan as a', 'k.id_atasan', '=', 'a.id')
            ->where('k.role', '!=', 'hr_admin')
            ->select(
                'k.*',
                'd.nama_divisi',
                'a.nama_lengkap as nama_atasan',
                'a.jabatan as jabatan_atasan'
            );

        if ($search) {
            $queryKaryawan->where(function ($q) use ($search) {
                $q->where('k.nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('k.jabatan', 'like', "%{$search}%")
                    ->orWhere('k.username', 'like', "%{$search}%");
            });
        }

        if ($filterDivisi) {
            $queryKaryawan->where('k.id_divisi', $filterDivisi);
        }

        $karyawanList = $queryKaryawan->orderBy('k.id')->get();

        $penugasanPeriode = $periodeAktif
            ? DB::table('penugasan')->where('id_periode', $periodeAktif->id)->get(['id_penilai', 'id_yang_dinilai', 'status', 'hubungan'])
            : collect();
        $penugasanByPenilai = $penugasanPeriode->groupBy('id_penilai');

        $soal = $periodeAktif ? DB::table('pertanyaan as p')->join('kompetensi as k', 'k.id', '=', 'p.id_kompetensi')
            ->where('p.id_periode', $periodeAktif->id)->where('p.is_aktif', true)
            ->get(['k.jenis_kompetensi as jenis', 'p.target_rater', 'p.id_divisi']) : collect();

        $divisiDinilai = DB::table('karyawan')->pluck('id_divisi', 'id');

        foreach ($karyawanList as $k) {
            $tugas = $penugasanByPenilai[$k->id] ?? collect();
            $totalTugas = $tugas->count();
            $selesaiTugas = $tugas->where('status', 'Submitted')->count();

            $k->soal = [];
            foreach (['Core', 'Teknis'] as $jenis) {
                $total = $isi = 0;
                foreach ($tugas as $t) {
                    $n = $soal->filter(fn ($q) => $q->jenis === $jenis
                        && ($q->id_divisi === null || $q->id_divisi == ($divisiDinilai[$t->id_yang_dinilai] ?? null))
                        && in_array($t->hubungan, json_decode($q->target_rater ?? '[]', true) ?: [$t->hubungan]))->count();
                    $total += $n;
                    $isi += $t->status === 'Submitted' ? $n : 0;
                }
                $k->soal[$jenis] = "$isi/$total";
            }
            $k->total_tugas = $totalTugas;
            $k->selesai_tugas = $selesaiTugas;
            $k->persen = $totalTugas > 0 ? round(($selesaiTugas / $totalTugas) * 100) : 0;
        }

        $divisiByKaryawan = DB::table('karyawan')->pluck('id_divisi', 'id');
        $monitoringDivisi = [];
        foreach ($divisiList as $div) {
            $jumlahKaryawan = DB::table('karyawan')->where('id_divisi', $div->id)->where('role', '!=', 'hr_admin')->count();
            $tugasDivisi = $penugasanPeriode->filter(fn ($p) => ($divisiByKaryawan[$p->id_penilai] ?? null) == $div->id);
            $totalForm = $tugasDivisi->count();
            $selesaiForm = $tugasDivisi->where('status', 'Submitted')->count();

            $persen = $totalForm > 0 ? round(($selesaiForm / $totalForm) * 100) : 0;
            $monitoringDivisi[] = (object) [
                'nama' => $div->nama_divisi,
                'jumlah_karyawan' => $jumlahKaryawan,
                'total_form' => $totalForm,
                'selesai_form' => $selesaiForm,
                'persen' => $persen,
            ];
        }

        $totalSemuaForm = $penugasanPeriode->count();
        $totalSelesaiForm = $penugasanPeriode->where('status', 'Submitted')->count();
        $persenTotal = $totalSemuaForm > 0 ? round(($totalSelesaiForm / $totalSemuaForm) * 100, 1) : 0;

        $rerataSkor = round((float) DB::table('assessment_scores as s')
            ->join('assessments as a', 'a.id', '=', 's.assessment_id')
            ->join('periods as p', 'p.id', '=', 'a.period_id')
            ->where('p.nama', $periodeAktif?->nama_periode)->avg('s.skor'), 2);

        $semuaAtasan = DB::table('karyawan')->where('role', '!=', 'hr_admin')->where('status_aktif', true)->where(function ($q) { $q->where('role', 'atasan')->orWhereRaw("LOWER(jabatan) LIKE '%head%'"); })->orderBy('nama_lengkap')->get();

        return view('hr.dashboard', compact(
            'periodeAktif',
            'divisiList',
            'karyawanList',
            'monitoringDivisi',
            'totalSemuaForm',
            'totalSelesaiForm',
            'persenTotal',
            'rerataSkor',
            'semuaAtasan',
            'search',
            'filterDivisi'
        ));
    }

    public function storeKaryawan(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:150',
            'jabatan' => 'required|string|max:100',
            'id_divisi' => 'required|exists:divisi,id',
            'username' => 'required|string|unique:karyawan,username',
            'email' => 'required|email|unique:karyawan,email',
            'role' => 'required|in:karyawan,atasan,hr_admin',
        ]);

        $username = strtoupper(trim($request->username));
        $hash = Hash::make('password123');

        DB::transaction(function () use ($request, $username, $hash) {
            DB::table('karyawan')->insert([
                'nama_lengkap' => $request->nama_lengkap,
                'jabatan' => $request->jabatan,
                'id_divisi' => $request->id_divisi,
                'id_atasan' => $request->id_atasan ?: null,
                'email' => $request->email,
                'no_hp' => $request->no_hp,
                'username' => $username,
                'password_hash' => $hash,
                'role' => $request->role,
                'percobaan_login' => 0,
                'is_diblokir' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('users')) {
                $userId = DB::table('users')->where('username', $username)->value('id');
                if (! $userId) {
                    $userId = DB::table('users')->insertGetId([
                        'name' => $request->nama_lengkap,
                        'email' => $request->email,
                        'username' => $username,
                        'password' => $hash,
                        'percobaan_gagal' => 0,
                        'diblokir_pada' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($request->role !== 'hr_admin' && Schema::hasTable('employees')) {
                    $atasanKode = $request->id_atasan
                        ? DB::table('karyawan')->where('id', $request->id_atasan)->value('username')
                        : null;
                    $atasanEmpId = $atasanKode
                        ? DB::table('employees')->where('kode', $atasanKode)->value('id')
                        : null;

                    DB::table('employees')->updateOrInsert(
                        ['kode' => $username],
                        [
                            'user_id' => $userId,
                            'nama' => $request->nama_lengkap,
                            'jabatan' => $request->jabatan,
                            'division_id' => $request->id_divisi,
                            'atasan_id' => $atasanEmpId,
                        ]
                    );
                }
            }
        });

        $this->logAksi('Tambah Karyawan', "Menambahkan karyawan baru: {$request->nama_lengkap} ({$username})");

        return back()->with('success', "Karyawan {$request->nama_lengkap} berhasil ditambahkan dan siap login (Password: password123).");
    }

    public function updateRelasiKaryawan(Request $request, $id)
    {
        $karyawan = DB::table('karyawan')->where('id', $id)->firstOrFail();

        DB::table('karyawan')->where('id', $id)->update([
            'id_divisi' => $request->id_divisi,
            'id_atasan' => $request->id_atasan ?: null,
            'role' => $request->role,
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('employees')) {
            $atasanKode = $request->id_atasan
                ? DB::table('karyawan')->where('id', $request->id_atasan)->value('username')
                : null;
            $atasanEmpId = $atasanKode
                ? DB::table('employees')->where('kode', $atasanKode)->value('id')
                : null;

            DB::table('employees')->where('kode', $karyawan->username)->update([
                'division_id' => $request->id_divisi,
                'atasan_id' => $atasanEmpId,
            ]);
        }

        $this->logAksi('Update Relasi', "Mengubah divisi/atasan karyawan {$karyawan->nama_lengkap}");

        return back()->with('success', 'Relasi atasan & divisi karyawan berhasil diperbarui di seluruh portal.');
    }

    public function bukaBlokir($id)
    {
        $karyawan = DB::table('karyawan')->where('id', $id)->firstOrFail();

        DB::table('karyawan')->where('id', $id)->update([
            'percobaan_login' => 0,
            'is_diblokir' => false,
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('users')) {
            DB::table('users')->where('username', $karyawan->username)->update([
                'percobaan_gagal' => 0,
                'diblokir_pada' => null,
                'updated_at' => now(),
            ]);
        }

        $this->logAksi('Buka Blokir Akun', "Membuka blokir login untuk {$karyawan->nama_lengkap} ({$karyawan->username})");

        return back()->with('success', "Akun {$karyawan->nama_lengkap} ({$karyawan->username}) berhasil dibuka blokirnya dan siap login kembali!");
    }

    /** Reset kata sandi karyawan yang lupa: dibuatkan kata sandi sementara acak dan blokir sekaligus dibuka. */
    public function resetPassword($id)
    {
        $karyawan = DB::table('karyawan')->where('id', $id)->where('role', '!=', 'hr_admin')->firstOrFail();
        $akun = DB::table('users')->where('username', $karyawan->username)->first();

        if (! $akun) {
            return back()->with('error', "Akun login {$karyawan->nama_lengkap} tidak ditemukan.");
        }

        // Tanpa huruf/angka yang mirip (0, O, 1, l, I) agar mudah diketik ulang.
        $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $sementara = '';
        for ($i = 0; $i < 8; $i++) {
            $sementara .= $huruf[random_int(0, strlen($huruf) - 1)];
        }
        $hash = Hash::make($sementara);

        DB::transaction(function () use ($karyawan, $akun, $hash) {
            DB::table('users')->where('id', $akun->id)->update([
                'password' => $hash,
                'remember_token' => null,
                'percobaan_gagal' => 0,
                'diblokir_pada' => null,
                'updated_at' => now(),
            ]);

            DB::table('karyawan')->where('id', $karyawan->id)->update([
                'password_hash' => $hash,
                'percobaan_login' => 0,
                'is_diblokir' => false,
                'updated_at' => now(),
            ]);
        });

        $this->logAksi('Reset Kata Sandi', "Mereset kata sandi {$karyawan->nama_lengkap} ({$karyawan->username})");

        return back()->with('password_sementara', [
            'nama' => $karyawan->nama_lengkap,
            'username' => $karyawan->username,
            'password' => $sementara,
        ]);
    }

    public function toggleAktifKaryawan($id)
    {
        $karyawan = DB::table('karyawan')->where('id', $id)->firstOrFail();
        $statusBaru = ! ($karyawan->status_aktif ?? true);

        DB::table('karyawan')->where('id', $id)->update([
            'status_aktif' => $statusBaru,
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'status_aktif')) {
            DB::table('employees')->where('kode', $karyawan->username)->update([
                'status_aktif' => $statusBaru,
            ]);
        }

        $label = $statusBaru ? 'diaktifkan kembali' : 'dinonaktifkan (Resign / Keluar) — histori penilaian tetap tersimpan';
        $this->logAksi('Status Karyawan', "Akun {$karyawan->nama_lengkap} ({$karyawan->username}) {$label}");

        return back()->with('success', "Status karyawan {$karyawan->nama_lengkap} berhasil {$label}.");
    }

    public function kirimPengingat()
    {
        $this->syncDariPortalKaryawan();

        $periodeAktif = $this->periodeTerkini();

        $tertunda = $periodeAktif
            ? DB::table('penugasan')->where('id_periode', $periodeAktif->id)->whereIn('status', ['Assigned', 'Draft'])->count()
            : 0;

        $jumlahKaryawan = $periodeAktif
            ? DB::table('penugasan')->where('id_periode', $periodeAktif->id)->whereIn('status', ['Assigned', 'Draft'])->distinct('id_penilai')->count('id_penilai')
            : 0;

        if (Schema::hasTable('periods')) {
            if (! Schema::hasColumn('periods', 'pengingat_terakhir')) {
                Schema::table('periods', function ($table) {
                    $table->timestamp('pengingat_terakhir')->nullable();
                });
            }

            DB::table('periods')->where('aktif', true)->update([
                'pengingat_terakhir' => now(),
            ]);
        }

        $this->logAksi('Kirim Pengingat Massal', "Mengirim notifikasi pengingat ke {$jumlahKaryawan} karyawan ({$tertunda} form tertunda).");

        return back()->with('success', "Pengingat massal terkirim ke {$jumlahKaryawan} karyawan ({$tertunda} form belum selesai)!");
    }

    // 2. HALAMAN PERIODE, BOBOT & KAMUS KOMPETENSI
    public function periode()
    {
        $this->syncDariPortalKaryawan();

        $periodeAktif = $this->periodeTerkini();
        $daftarPeriode = DB::table('periode')->orderByDesc('id')->get();
        $divisiList = DB::table('divisi')->get();
        $kompetensiList = DB::table('kompetensi as k')
            ->leftJoin('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->select('k.*', 'd.nama_divisi')
            ->orderBy('k.jenis_kompetensi')
            ->orderBy('k.id')
            ->get();
        $bobotList = DB::table('pengaturan_bobot')->get()->keyBy('nama_bobot');

        $totalForm = $periodeAktif ? DB::table('penugasan')->where('id_periode', $periodeAktif->id)->count() : 0;
        $selesaiForm = $periodeAktif ? DB::table('penugasan')->where('id_periode', $periodeAktif->id)->where('status', 'Submitted')->count() : 0;

        return view('hr.periode', compact(
            'periodeAktif',
            'daftarPeriode',
            'divisiList',
            'kompetensiList',
            'bobotList',
            'totalForm',
            'selesaiForm'
        ));
    }

    public function storePeriode(Request $request)
    {
        $request->validate([
            'nama_periode' => 'required|string|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:Draft,Scheduled,Closed,Archived',
        ]);

        $id = DB::table('periode')->insertGetId([
            'nama_periode' => $request->nama_periode,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'status' => $request->status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->syncPeriodeKeEmployees(DB::table('periode')->where('id', $id)->first());
        $this->logAksi('Buat Periode', "Membuat periode evaluasi: {$request->nama_periode}");

        return back()->with('success', "Periode {$request->nama_periode} berhasil dibuat. Isi bank pertanyaannya, lalu aktifkan.");
    }

    public function toggleStatusPeriode($id)
    {
        $periode = DB::table('periode')->where('id', $id)->firstOrFail();
        $statusBaru = $periode->status === 'Active' ? 'Closed' : 'Active';

        if ($statusBaru === 'Active' && ! DB::table('pertanyaan')->where('id_periode', $id)->where('is_aktif', true)->exists()) {
            return back()->with('error', 'Isi dulu bank pertanyaan periode ini sebelum diaktifkan.');
        }

        if ($statusBaru === 'Active') {
            DB::table('periode')->where('status', 'Active')->update(['status' => 'Closed']);
        }

        DB::table('periode')->where('id', $id)->update([
            'status' => $statusBaru,
            'updated_at' => now(),
        ]);

        $this->syncPeriodeKeEmployees(DB::table('periode')->where('id', $id)->first());
        if ($statusBaru === 'Active') {
            $this->generateMatriks($id);
        }
        $this->logAksi('Ubah Status Periode', "Periode {$periode->nama_periode} diubah menjadi {$statusBaru}");

        return back()->with('success', "Status periode {$periode->nama_periode} diubah menjadi {$statusBaru}.");
    }

    private function susunPasangan(array $karyawan, int $jumlahSetim = 2, int $jumlahLintas = 2): array
    {
        usort($karyawan, fn ($a, $b) => [$a->id_divisi, $a->id] <=> [$b->id_divisi, $b->id]);
        $karyawan = array_values($karyawan);
        $total = count($karyawan);

        $ukuranDivisi = array_count_values(array_map(fn ($k) => $k->id_divisi, $karyawan));
        $geser = $ukuranDivisi ? max($ukuranDivisi) : 1;

        $pasangan = [];
        $sudah = [];
        $tambah = function ($penilai, $dinilai, $hubungan, $sumber) use (&$pasangan, &$sudah) {
            $kunci = $penilai->id.'-'.$dinilai->id;
            if (isset($sudah[$kunci])) {
                return;
            }
            $sudah[$kunci] = true;
            $pasangan[] = [$penilai->id, $dinilai->id, $hubungan, $sumber];
        };

        $perDivisi = [];
        foreach ($karyawan as $k) {
            $perDivisi[$k->id_divisi][] = $k;
        }

        foreach ($karyawan as $posisi => $target) {
            $atasan = null;
            foreach ($karyawan as $k) {
                if ($k->id == $target->id_atasan) {
                    $atasan = $k;
                    break;
                }
            }
            if ($atasan) {
                $tambah($atasan, $target, 'Atasan', 'atasan');
                $tambah($target, $atasan, 'Bawahan', 'bawahan');

                $lingkar = array_values(array_filter($perDivisi[$target->id_divisi] ?? [], fn ($k) => $k->id != $target->id_atasan));
                $m = count($lingkar);
                $idx = array_search($target->id, array_column($lingkar, 'id'));
                for ($i = 1; $idx !== false && $i <= min($jumlahSetim, $m - 1); $i++) {
                    $tambah($lingkar[($idx + $i) % $m], $target, 'Rekan Setim', 'setim');
                }
            }

            for ($j = 1; $j <= $jumlahLintas; $j++) {
                for ($langkah = 0; $langkah < $total; $langkah++) {
                    $calon = $karyawan[($posisi + $geser * $j + $langkah) % $total];
                    if ($calon->id_divisi != $target->id_divisi && ! isset($sudah[$calon->id.'-'.$target->id])) {
                        $tambah($calon, $target, 'Lintas Divisi', 'lintas');
                        break;
                    }
                }
            }
        }

        return $pasangan;
    }

    private function generateMatriks($idPeriode)
    {
        $periodeHr = DB::table('periode')->where('id', $idPeriode)->firstOrFail();
        $periodEmpId = $this->syncPeriodeKeEmployees($periodeHr);

        $karyawan = DB::table('karyawan')->where('role', '!=', 'hr_admin')->get();
        $karyawanById = $karyawan->keyBy('id');
        $empMap = Schema::hasTable('employees') ? DB::table('employees')->pluck('id', 'kode') : collect();

        $existingPenugasan = DB::table('penugasan')
            ->where('id_periode', $idPeriode)
            ->get(['id_penilai', 'id_yang_dinilai', 'hubungan'])
            ->mapWithKeys(fn ($r) => ["{$r->id_penilai}-{$r->id_yang_dinilai}-{$r->hubungan}" => true])
            ->all();

        $existingAssessments = ($periodEmpId && Schema::hasTable('assessments'))
            ? DB::table('assessments')
                ->where('period_id', $periodEmpId)
                ->get(['penilai_id', 'dinilai_id'])
                ->mapWithKeys(fn ($r) => ["{$r->penilai_id}-{$r->dinilai_id}" => true])
                ->all()
            : [];

        $now = now();
        $insertPenugasan = [];
        $insertAssessments = [];

        $tambahTugas = function ($penilai, $dinilai, $hubungan, $sumber) use (
            $idPeriode,
            $periodEmpId,
            $empMap,
            &$existingPenugasan,
            &$existingAssessments,
            &$insertPenugasan,
            &$insertAssessments,
            $now
        ) {
            $keyHr = "{$penilai->id}-{$dinilai->id}-{$hubungan}";
            if (! isset($existingPenugasan[$keyHr])) {
                $existingPenugasan[$keyHr] = true;
                $insertPenugasan[] = [
                    'id_periode' => $idPeriode,
                    'id_penilai' => $penilai->id,
                    'id_yang_dinilai' => $dinilai->id,
                    'hubungan' => $hubungan,
                    'status' => 'Assigned',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $empPenilaiId = $empMap[$penilai->username] ?? null;
            $empDinilaiId = $empMap[$dinilai->username] ?? null;

            if ($periodEmpId && $empPenilaiId && $empDinilaiId) {
                $keyEmp = "{$empPenilaiId}-{$empDinilaiId}";
                if (! isset($existingAssessments[$keyEmp])) {
                    $existingAssessments[$keyEmp] = true;
                    $insertAssessments[] = [
                        'period_id' => $periodEmpId,
                        'penilai_id' => $empPenilaiId,
                        'dinilai_id' => $empDinilaiId,
                        'sumber' => $sumber,
                        'status' => 'menunggu',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        };

        foreach ($this->susunPasangan($karyawan->all(), $karyawan->count(), $karyawan->count()) as [$idPenilai, $idDinilai, $hubungan, $sumber]) {
            $tambahTugas($karyawanById[$idPenilai], $karyawanById[$idDinilai], $hubungan, $sumber);
        }

        DB::transaction(function () use ($insertPenugasan, $insertAssessments) {
            foreach (array_chunk($insertPenugasan, 100) as $chunk) {
                DB::table('penugasan')->insert($chunk);
            }
            if (Schema::hasTable('assessments')) {
                foreach (array_chunk($insertAssessments, 100) as $chunk) {
                    DB::table('assessments')->insert($chunk);
                }
            }
        });

        $jumlahDibuat = count($insertPenugasan);
        $this->logAksi('Generate Matriks', "Menghasilkan {$jumlahDibuat} penugasan 360° otomatis pada periode {$periodeHr->nama_periode}");

        return back()->with('success', "Matriks Penilai 360° berhasil di-generate & dikirim ke Portal Karyawan! ({$jumlahDibuat} tugas baru).");
    }

public function updateBobot(Request $request)
    {
        if ($request->has('bobot')) {
            DB::transaction(function () use ($request) {
                foreach ($request->bobot as $nama => $nilai) {
                    DB::table('pengaturan_bobot')->where('nama_bobot', $nama)->update([
                        'persentase' => (float) $nilai,
                        'updated_at' => now(),
                    ]);
                }

                // Sinkronkan bobot_persen pada tabel kompetensi agar total tiap jenis sesuai bobot Core & Teknis
                foreach (['Core', 'Teknis'] as $jenis) {
                    if (! isset($request->bobot[$jenis])) {
                        continue;
                    }
                    $targetJenis = (float) $request->bobot[$jenis];
                    $items = DB::table('kompetensi')->where('jenis_kompetensi', $jenis)->get();
                    $jumlah = $items->count();

                    if ($jumlah > 0) {
                        $perItem = round($targetJenis / $jumlah, 2);
                        DB::table('kompetensi')
                            ->where('jenis_kompetensi', $jenis)
                            ->update([
                                'bobot_persen' => $perItem,
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
        }

        $this->logAksi('Update Bobot', 'Memperbarui konfigurasi bobot penilaian 360° & menyinkronkan bobot kamus kompetensi');

        return back()->with('success', 'Konfigurasi bobot penilaian berhasil disimpan & disinkronkan ke Kamus Kompetensi!');
    }

    public function storeKompetensi(Request $request)
    {
        $request->validate([
            'nama_kompetensi' => 'required|string|max:150',
            'jenis_kompetensi' => 'required|in:Core,Teknis',
            'bobot_persen' => 'required|numeric|min:1|max:100',
        ]);

        DB::table('kompetensi')->insert([
            'id_divisi' => $request->jenis_kompetensi === 'Teknis' ? $request->id_divisi : null,
            'nama_kompetensi' => $request->nama_kompetensi,
            'jenis_kompetensi' => $request->jenis_kompetensi,
            'bobot_persen' => $request->bobot_persen,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Kompetensi {$request->nama_kompetensi} ({$request->bobot_persen}%) berhasil ditambahkan.");
    }

    public function exportKompetensi()
    {
        $data = DB::table('kompetensi as k')
            ->leftJoin('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->select('k.id', 'k.nama_kompetensi', 'k.jenis_kompetensi', 'd.nama_divisi', 'k.bobot_persen')
            ->orderBy('k.jenis_kompetensi')
            ->orderBy('k.id')
            ->get();
        $filename = 'Kamus_Kompetensi_SIKAP_'.date('Ymd').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['No', 'Kode', 'Nama Kompetensi', 'Kategori', 'Cakupan Divisi', 'Bobot (%)'], ';');
            foreach ($data as $idx => $row) {
                fputcsv($file, [
                    $idx + 1,
                    'KMP-' . str_pad((string) $row->id, 2, '0', STR_PAD_LEFT),
                    trim(strip_tags((string) $row->nama_kompetensi)),
                    $row->jenis_kompetensi,
                    $row->nama_divisi ?? 'Seluruh Divisi (Universal)',
                    number_format((float) $row->bobot_persen, 2, ',', '.'),
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // 3. HALAMAN BANK PERTANYAAN BARS
    public function kuesioner(Request $request)
    {
        $periode = DB::table('periode')->where('id', $request->query('periode'))->first();
        if (! $periode) {
            return redirect()->route('hr.periode');
        }
        $kompetensiList = DB::table('kompetensi')->get();
        $pertanyaanList = DB::table('pertanyaan as p')
            ->join('kompetensi as k', 'p.id_kompetensi', '=', 'k.id')
            ->leftJoin('divisi as d', 'd.id', '=', 'p.id_divisi')
            ->select('p.*', 'k.nama_kompetensi', 'k.jenis_kompetensi', 'd.nama_divisi')
            ->orderBy('k.jenis_kompetensi')
            ->orderBy('p.id')
            ->where('p.id_periode', $periode->id)
            ->get();

        $divisiList = DB::table('divisi')->orderBy('nama_divisi')->get();

        return view('hr.kuesioner', compact('periode', 'kompetensiList', 'pertanyaanList', 'divisiList'));
    }

    public function storePertanyaan(Request $request)
    {
        $request->validate([
            'id_periode' => 'required|exists:periode,id',
            'id_kompetensi' => 'required|exists:kompetensi,id',
            'id_divisi' => 'nullable|exists:divisi,id',
            'teks_pertanyaan' => 'required|string',
            'rubrik_1' => 'required|string',
            'rubrik_2' => 'required|string',
            'rubrik_3' => 'required|string',
            'rubrik_4' => 'required|string',
            'rubrik_5' => 'required|string',
        ]);

        $teknis = DB::table('kompetensi')->where('id', $request->id_kompetensi)->value('jenis_kompetensi') === 'Teknis';
        if ($teknis && ! $request->filled('id_divisi')) {
            return back()->with('error', 'Pilih divisi untuk pertanyaan teknis.');
        }

        DB::table('pertanyaan')->insert([
            'id_divisi' => $teknis ? $request->id_divisi : null,
            'id_periode' => $request->id_periode,
            'id_kompetensi' => $request->id_kompetensi,
            'teks_pertanyaan' => $request->teks_pertanyaan,
            'rubrik_1' => $request->rubrik_1,
            'rubrik_2' => $request->rubrik_2,
            'rubrik_3' => $request->rubrik_3,
            'rubrik_4' => $request->rubrik_4,
            'rubrik_5' => $request->rubrik_5,
            'target_rater' => json_encode($request->target_rater ?? ['Self', 'Atasan', 'Rekan Setim', 'Bawahan', 'Lintas Divisi']),
            'wajib_catatan' => $request->has('wajib_catatan'),
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logAksi('Tambah Pertanyaan BARS', 'Menambahkan butir pertanyaan baru ke bank soal');

        return back()->with('success', 'Butir pertanyaan BARS 1–5 berhasil ditambahkan ke Bank Soal!');
    }

    public function togglePertanyaan($id)
    {
        $p = DB::table('pertanyaan')->where('id', $id)->first();
        DB::table('pertanyaan')->where('id', $id)->update([
            'is_aktif' => ! $p->is_aktif,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status aktif pertanyaan diperbarui.');
    }

    public function deletePertanyaan($id)
    {
        DB::table('pertanyaan')->where('id', $id)->delete();

        return back()->with('success', 'Pertanyaan berhasil dihapus dari bank soal.');
    }

    // 4. HALAMAN REKAP LAPORAN 360 & KALIBRASI
    public function laporan()
    {
        $this->syncDariPortalKaryawan();

        $periodeAktif = $this->periodeTerkini();

        $karyawanList = DB::table('karyawan as k')
            ->leftJoin('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->leftJoin('rekap_laporan as r', function ($join) use ($periodeAktif) {
                $join->on('k.id', '=', 'r.id_karyawan');
                if ($periodeAktif) {
                    $join->where('r.id_periode', '=', $periodeAktif->id);
                }
            })
            ->leftJoin('idp_plan as idp', 'r.id', '=', 'idp.id_rekap')
            ->where('k.role', '!=', 'hr_admin')
            ->select(
                'k.id as id_karyawan',
                'k.nama_lengkap',
                'k.jabatan',
                'd.nama_divisi',
                'r.id as id_rekap',
                'r.total_skor_akhir',
                'r.skor_self',
                'r.skor_others',
                'r.gap_skor',
                'r.status_laporan',
                'r.catatan_kalibrasi',
                'idp.status_idp',
                'idp.pemicu',
                'idp.rencana_aksi',
                'idp.jadwal_1on1'
            )
            ->orderBy('k.id')
            ->get();

        $detailSemua = DB::table('rekap_nilai_detail')->get()->groupBy('id_rekap');
        foreach ($karyawanList as $item) {
            $item->detail_sumber = $item->id_rekap ? ($detailSemua[$item->id_rekap] ?? collect()) : collect();
        }

        return view('hr.laporan', compact('periodeAktif', 'karyawanList'));
    }

    public function hitungRekap360()
    {
        $this->syncDariPortalKaryawan();

        $periodeAktif = $this->periodeTerkini();

        if (! $periodeAktif) {
            return back()->with('error', 'Tidak ada periode evaluasi yang ditemukan.');
        }

        $periodEmp = Schema::hasTable('periods')
            ? DB::table('periods')->where('nama', $periodeAktif->nama_periode)->first()
            : null;
        $empMap = Schema::hasTable('employees') ? DB::table('employees')->pluck('id', 'kode') : collect();

        $bobotMap = [
            'atasan' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Atasan')->value('persentase') ?? 35),
            'setim' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Rekan Setim')->value('persentase') ?? 25),
            'bawahan' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Bawahan')->value('persentase') ?? 20),
            'lintas' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Lintas Divisi')->value('persentase') ?? 10),
            'diri' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Self')->value('persentase') ?? 10),
        ];

        $bobotJenis = [
            'Core' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Core')->value('persentase') ?? 50),
            'Teknis' => (float) (DB::table('pengaturan_bobot')->where('nama_bobot', 'Teknis')->value('persentase') ?? 50),
        ];

        $metaByCompId = [];
        if (Schema::hasTable('competencies') && Schema::hasTable('kompetensi')) {
            $hrKompMap = DB::table('kompetensi')->get(['nama_kompetensi', 'jenis_kompetensi', 'bobot_persen'])
                ->mapWithKeys(fn ($k) => [mb_strtolower(trim($k->nama_kompetensi)) => $k]);
            foreach (DB::table('competencies')->get(['id', 'nama']) as $c) {
                $hrKomp = $hrKompMap[mb_strtolower(trim($c->nama))] ?? null;
                $metaByCompId[$c->id] = [
                    'jenis' => $hrKomp->jenis_kompetensi ?? 'Core',
                    'bobot' => (float) ($hrKomp->bobot_persen ?? 0),
                ];
            }
        }

        $namaSumberLabel = [
            'atasan' => 'Atasan Langsung',
            'setim' => 'Rekan Satu Divisi',
            'bawahan' => 'Bawahan',
            'lintas' => 'Rekan Lintas Divisi',
            'diri' => 'Diri Sendiri',
        ];

        $semuaSkorAsli = ($periodEmp && Schema::hasTable('assessments'))
            ? DB::table('assessments as a')
                ->join('assessment_scores as s', 'a.id', '=', 's.assessment_id')
                ->where('a.period_id', $periodEmp->id)
                ->where('a.status', 'selesai')
                ->select('a.dinilai_id', 'a.id as assessment_id', 'a.sumber', 's.competency_id', 's.skor')
                ->get()
                ->groupBy('dinilai_id')
            : collect();

        $hitungSkorTertimbangJenis = function ($rows) use ($metaByCompId, $bobotJenis) {
            if ($rows->isEmpty()) {
                return null;
            }
            $totalBobotJenis = 0.0;
            $nilaiBobotJenis = 0.0;

            foreach (['Core', 'Teknis'] as $jenis) {
                $subset = $rows->filter(fn ($r) => ($metaByCompId[$r->competency_id]['jenis'] ?? 'Core') === $jenis);
                if ($subset->isEmpty() || ($bobotJenis[$jenis] ?? 0) <= 0) {
                    continue;
                }

                // Rata-rata per kompetensi dulu, lalu timbang dengan bobot_persen tiap kompetensi (jika > 0)
                $perKomp = $subset->groupBy('competency_id');
                $totalBobotKomp = 0.0;
                $nilaiBobotKomp = 0.0;
                foreach ($perKomp as $compId => $compRows) {
                    $bobotKomp = $metaByCompId[$compId]['bobot'] ?? 0;
                    if ($bobotKomp > 0) {
                        $totalBobotKomp += $bobotKomp;
                        $nilaiBobotKomp += (float) $compRows->avg('skor') * $bobotKomp;
                    }
                }
                $skorJenis = $totalBobotKomp > 0
                    ? ($nilaiBobotKomp / $totalBobotKomp)
                    : (float) $subset->avg('skor');

                $totalBobotJenis += $bobotJenis[$jenis];
                $nilaiBobotJenis += $skorJenis * $bobotJenis[$jenis];
            }

            return $totalBobotJenis > 0 ? round($nilaiBobotJenis / $totalBobotJenis, 2) : round((float) $rows->avg('skor'), 2);
        };

        $karyawanList = DB::table('karyawan')->where('role', '!=', 'hr_admin')->get();
        $kompetensiDefault = DB::table('kompetensi')->first();

        DB::transaction(function () use ($karyawanList, $empMap, $semuaSkorAsli, $bobotMap, $namaSumberLabel, $periodeAktif, $kompetensiDefault, $hitungSkorTertimbangJenis) {
            foreach ($karyawanList as $k) {
                $empId = $empMap[$k->username] ?? null;
                $skorAsli = $empId ? ($semuaSkorAsli[$empId] ?? collect()) : collect();

                $perSumber = [];
                foreach (['diri', 'atasan', 'setim', 'bawahan', 'lintas'] as $s) {
                    $rows = $skorAsli->where('sumber', $s);
                    if ($rows->isNotEmpty()) {
                        $perSumber[$s] = [
                            'jumlah' => $rows->unique('assessment_id')->count(),
                            'rata' => $hitungSkorTertimbangJenis($rows),
                        ];
                    }
                }

                $skorSelf = $perSumber['diri']['rata'] ?? 0;

                $totalBobotOthers = 0;
                $nilaiBobotOthers = 0;
                foreach (['atasan', 'setim', 'bawahan', 'lintas'] as $s) {
                    if (isset($perSumber[$s])) {
                        $totalBobotOthers += $bobotMap[$s];
                        $nilaiBobotOthers += $perSumber[$s]['rata'] * $bobotMap[$s];
                    }
                }
                $skorOthers = $totalBobotOthers > 0 ? round($nilaiBobotOthers / $totalBobotOthers, 2) : 0;

                $totalBobotSemua = 0;
                $nilaiBobotSemua = 0;
                foreach ($perSumber as $s => $info) {
                    $totalBobotSemua += $bobotMap[$s];
                    $nilaiBobotSemua += $info['rata'] * $bobotMap[$s];
                }
                $totalSkor = $totalBobotSemua > 0 ? round($nilaiBobotSemua / $totalBobotSemua, 2) : 0;
                $gapSkor = ($skorSelf > 0 && $skorOthers > 0) ? round(abs($skorSelf - $skorOthers), 2) : 0;
                $butuhIdp = ($totalSkor > 0 && ($totalSkor < 3.00 || $gapSkor > 0.30));

                $rekapExisting = DB::table('rekap_laporan')
                    ->where('id_periode', $periodeAktif->id)
                    ->where('id_karyawan', $k->id)
                    ->first();

                if ($rekapExisting) {
                    DB::table('rekap_laporan')->where('id', $rekapExisting->id)->update([
                        'total_skor_akhir' => $totalSkor,
                        'skor_self' => $skorSelf,
                        'skor_others' => $skorOthers,
                        'gap_skor' => $gapSkor,
                        'updated_at' => now(),
                    ]);
                    $idRekap = $rekapExisting->id;
                } else {
                    $idRekap = DB::table('rekap_laporan')->insertGetId([
                        'id_periode' => $periodeAktif->id,
                        'id_karyawan' => $k->id,
                        'total_skor_akhir' => $totalSkor,
                        'skor_self' => $skorSelf,
                        'skor_others' => $skorOthers,
                        'gap_skor' => $gapSkor,
                        'status_laporan' => 'HR Review',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('rekap_nilai_detail')->where('id_rekap', $idRekap)->delete();
                if ($kompetensiDefault && ! empty($perSumber)) {
                    $jumlahGabungan = 0;
                    $nilaiGabungan = 0;
                    $detailRows = [];

                    foreach ($perSumber as $s => $info) {
                        if (in_array($s, ['diri', 'atasan']) || $info['jumlah'] >= 3) {
                            $detailRows[] = [
                                'id_rekap' => $idRekap,
                                'id_kompetensi' => $kompetensiDefault->id,
                                'sumber_penilaian' => $namaSumberLabel[$s],
                                'jumlah_penilai' => $info['jumlah'],
                                'rata_rata_skor' => $info['rata'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        } else {
                            $jumlahGabungan += $info['jumlah'];
                            $nilaiGabungan += $info['rata'] * $info['jumlah'];
                        }
                    }

                    if ($jumlahGabungan > 0) {
                        $detailRows[] = [
                            'id_rekap' => $idRekap,
                            'id_kompetensi' => $kompetensiDefault->id,
                            'sumber_penilaian' => 'Rekan & Lainnya',
                            'jumlah_penilai' => $jumlahGabungan,
                            'rata_rata_skor' => round($nilaiGabungan / $jumlahGabungan, 2),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (! empty($detailRows)) {
                        DB::table('rekap_nilai_detail')->insert($detailRows);
                    }
                }

                if ($butuhIdp) {
                    $alasan = $totalSkor < 3.00 ? "Rerata Skor < 3.00 ({$totalSkor})" : "Gap Self vs Others > 0.30 ({$gapSkor})";
                    DB::table('idp_plan')->updateOrInsert(
                        ['id_rekap' => $idRekap],
                        [
                            'id_karyawan' => $k->id,
                            'id_atasan' => $k->id_atasan,
                            'pemicu' => $alasan,
                            'status_idp' => 'Planned',
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        });

        $this->logAksi('Kalkulasi Rekap 360', 'Menjalankan perhitungan agregasi skor asli berdasarkan bobot Core/Teknis, bobot kompetensi & sumber penilai.');

        return back()->with('success', 'Kalkulasi Skor 360° selesai dengan menerapkan bobot Core/Teknis & bobot kompetensi terbaru!');
    }

    public function simpanKalibrasi(Request $request, $idRekap)
    {
        DB::table('rekap_laporan')->where('id', $idRekap)->update([
            'catatan_kalibrasi' => $request->catatan_kalibrasi,
            'status_laporan' => $request->status_laporan ?? 'HR Review',
            'updated_at' => now(),
        ]);

        $rekap = DB::table('rekap_laporan')->where('id', $idRekap)->first();
        $karyawan = DB::table('karyawan')->where('id', $rekap->id_karyawan)->first();
        $periodeHr = DB::table('periode')->where('id', $rekap->id_periode)->first();

        if ($request->filled('jadwal_1on1') || $request->filled('rencana_aksi')) {
            DB::table('idp_plan')->updateOrInsert(
                ['id_rekap' => $idRekap],
                [
                    'id_karyawan' => $rekap->id_karyawan,
                    'id_atasan' => $karyawan->id_atasan,
                    'jadwal_1on1' => $request->jadwal_1on1,
                    'rencana_aksi' => $request->rencana_aksi,
                    'status_idp' => 'In Progress',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        if (Schema::hasTable('development_plans') && $karyawan && $periodeHr) {
            $empId = DB::table('employees')->where('kode', $karyawan->username)->value('id');
            $periodEmpId = DB::table('periods')->where('nama', $periodeHr->nama_periode)->value('id');

            if ($empId && $periodEmpId && ($request->filled('rencana_aksi') || $request->filled('catatan_kalibrasi'))) {
                $ringkasan = collect([
                    $request->rencana_aksi ? "Rencana Aksi: {$request->rencana_aksi}" : null,
                    $request->jadwal_1on1 ? "Jadwal Sesi 1-on-1 (Atasan + HR): {$request->jadwal_1on1}" : null,
                    $request->catatan_kalibrasi ? "Catatan Kalibrasi HR: {$request->catatan_kalibrasi}" : null,
                ])->filter()->implode(' | ');

                DB::table('development_plans')->updateOrInsert(
                    ['employee_id' => $empId, 'period_id' => $periodEmpId, 'judul' => 'Rencana Pengembangan Individu (IDP & 1-on-1)'],
                    [
                        'prioritas' => ($rekap->total_skor_akhir > 0 && $rekap->total_skor_akhir < 3.0) ? 'Tinggi' : 'Sedang',
                        'isi' => $ringkasan,
                    ]
                );
            }
        }

        $this->logAksi('Kalibrasi & 1-on-1', "Menyimpan catatan kalibrasi & IDP untuk {$karyawan->nama_lengkap}");

        return back()->with('success', 'Catatan kalibrasi, jadwal sesi 1-on-1, & IDP berhasil disimpan dan disinkronkan ke Portal Karyawan!');
    }

    public function publikasikanSemua()
    {
        $periodeAktif = $this->periodeTerkini();

        if ($periodeAktif) {
            DB::table('rekap_laporan')
                ->where('id_periode', $periodeAktif->id)
                ->update(['status_laporan' => 'Published', 'updated_at' => now()]);
        }

        $this->logAksi('Publikasi Laporan', 'Mempublikasikan seluruh laporan 360° ke portal karyawan');

        return back()->with('success', 'Seluruh laporan 360° telah dipublikasikan dan dapat dilihat karyawan di menu Laporan!');
    }

    public function exportRekapCsv()
    {
        $periodeAktif = $this->periodeTerkini();

        $query = DB::table('rekap_laporan as r')
            ->join('karyawan as k', 'r.id_karyawan', '=', 'k.id')
            ->join('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->select('k.username', 'k.nama_lengkap', 'k.jabatan', 'd.nama_divisi', 'r.skor_self', 'r.skor_others', 'r.gap_skor', 'r.total_skor_akhir', 'r.status_laporan', 'r.catatan_kalibrasi')
            ->orderBy('d.nama_divisi')
            ->orderBy('k.nama_lengkap');

        if ($periodeAktif) {
            $query->where('r.id_periode', $periodeAktif->id);
        }

        $data = $query->get();

        $filename = 'Rekap_Laporan_360_SIKAP_'.date('Ymd').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($data, $periodeAktif) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['No', 'NIK', 'Nama Karyawan', 'Jabatan', 'Divisi', 'Periode', 'Skor Self', 'Skor Penilai Lain', 'Gap', 'Skor Akhir 360', 'Predikat', 'Status Laporan', 'Catatan Kalibrasi HR'], ';');
            foreach ($data as $idx => $row) {
                $akhir = (float) $row->total_skor_akhir;
                $predikat = match (true) {
                    $akhir >= 4.50 => 'Sangat Baik (Teladan)',
                    $akhir >= 3.75 => 'Baik (Melampaui Standar)',
                    $akhir >= 3.00 => 'Cukup (Memenuhi Standar)',
                    $akhir > 0 => 'Perlu Pembinaan (IDP)',
                    default => 'Belum Dinilai',
                };
                fputcsv($file, [
                    $idx + 1,
                    $row->username,
                    $row->nama_lengkap,
                    $row->jabatan,
                    $row->nama_divisi,
                    $periodeAktif->nama_periode ?? '-',
                    number_format((float) $row->skor_self, 2, ',', '.'),
                    number_format((float) $row->skor_others, 2, ',', '.'),
                    number_format((float) $row->gap_skor, 2, ',', '.'),
                    number_format($akhir, 2, ',', '.'),
                    $predikat,
                    $row->status_laporan,
                    trim(preg_replace('/\s+/', ' ', strip_tags((string) ($row->catatan_kalibrasi ?? '-')))),
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function cetakRapor($idRekap)
    {
        $rapor = DB::table('rekap_laporan as r')
            ->join('karyawan as k', 'r.id_karyawan', '=', 'k.id')
            ->join('divisi as d', 'k.id_divisi', '=', 'd.id')
            ->join('periode as p', 'r.id_periode', '=', 'p.id')
            ->where('r.id', $idRekap)
            ->select('r.*', 'k.nama_lengkap', 'k.jabatan', 'd.nama_divisi', 'p.nama_periode')
            ->firstOrFail();

        $detailSumber = DB::table('rekap_nilai_detail')->where('id_rekap', $idRekap)->get();
        $idp = DB::table('idp_plan')->where('id_rekap', $idRekap)->first();

        return view('hr.cetak_rapor', compact('rapor', 'detailSumber', 'idp'));
    }
}
