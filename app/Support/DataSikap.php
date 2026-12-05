<?php

namespace App\Support;

use App\Http\Middleware\EnsureHr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DataSikap
{
    public const BOBOT_SUMBER = ['atasan' => 35, 'setim' => 25, 'bawahan' => 20, 'lintas' => 10, 'diri' => 10];

    public const NAMA_SUMBER = [
        'atasan' => 'Atasan Langsung', 'setim' => 'Rekan Satu Divisi', 'bawahan' => 'Bawahan',
        'lintas' => 'Rekan Lintas Divisi', 'diri' => 'Diri Sendiri',
    ];

    public const MINIMAL_PENILAI = 3;

    public static function bobotSumber(): array
    {
        if (! Schema::hasTable('pengaturan_bobot')) {
            return self::BOBOT_SUMBER;
        }

        $map = [
            'Atasan' => 'atasan',
            'Rekan Setim' => 'setim',
            'Bawahan' => 'bawahan',
            'Lintas Divisi' => 'lintas',
            'Self' => 'diri',
        ];

        $bobot = self::BOBOT_SUMBER;
        $rows = DB::table('pengaturan_bobot')->whereIn('nama_bobot', array_keys($map))->get();
        foreach ($rows as$r) {
            $key =$map[$r->nama_bobot];$bobot[$key] = (float)$r->persentase;
        }

        return $bobot;
    }

    public static function periode(): array
    {
        $p = DB::table('periods')->where('aktif', true)->first();
        if (! $p) { return ['id' => null, 'aktif' => false, 'nama' => '-', 'rentang' => '-']; }$rentang = Carbon::parse($p->mulai)->format('d/m/Y').' - '.Carbon::parse($p->selesai)->format('d/m/Y');

        return ['id' => $p->id, 'aktif' => true, 'nama' => $p->nama, 'rentang' =>$rentang];
    }

    private static function karyawan(): object
    {
        $query = fn () => DB::table('employees')->join('divisions', 'divisions.id', '=', 'employees.division_id')
            ->select('employees.*', 'divisions.nama as divisi', 'divisions.skor_rata');

        return (Auth::check() ? $query()->where('user_id', Auth::id())->first() : null)
            ?? $query()->where('kode', 'EMP-012')->firstOrFail();
    }

    private static function inisial(string $nama): string
    {
        return strtoupper(implode('', array_map(fn ($k) => $k[0], array_slice(explode(' ',$nama), 0, 2))));
    }

    public static function pengguna(): array
    {
        if (Auth::check() && EnsureHr::adalahHr(Auth::user())) {
            $u = Auth::user();

            return [
                'id_karyawan' => null,
                'inisial' => self::inisial($u->name ?? 'HR'),
                'nama' => $u->name ?? 'Admin HR',
                'peran' => 'HR Administrator',
                'foto' => $u->foto ?? null,
                'id' => $u->username ?? 'HR-001',
                'jabatan' => 'HR Administrator',
                'divisi' => 'Human Resources',
                'rata_divisi' => 0.0,
            ];
        }

        $k = self::karyawan();

        return [
            'id_karyawan' => $k->id,
            'inisial' => self::inisial($k->nama),
            'nama' => $k->nama,
            'peran' => 'Karyawan',
            'foto' => $k->foto ?? null,
            'id' => $k->kode,
            'jabatan' => $k->jabatan,
            'divisi' => $k->divisi,
            'rata_divisi' => (float) $k->skor_rata,
        ];
    }

    private static function tugas()
    {
        return DB::table('assessments')->where('period_id', self::periode()['id'])->where('penilai_id', self::karyawan()->id);
    }

    public static function penugasan(): array
    {
        return self::tugas()->join('employees', 'employees.id', '=', 'assessments.dinilai_id')
            ->orderBy('assessments.id')
            ->get(['assessments.id', 'assessments.sumber', 'employees.nama', 'employees.jabatan', 'employees.foto'])
            ->mapWithKeys(fn ($t) => [$t->id => [
                'inisial' => self::inisial($t->nama),
                'nama' => $t->nama,
                'sumber' => $t->sumber,
                'jabatan' => $t->jabatan,
                'foto' => $t->foto,
            ]])
            ->all();
    }

    public static function selesai(): array
    {
        return self::tugas()->where('status', 'selesai')->pluck('id')->all();
    }

    public static function kompetensi(): array
    {
        return DB::table('competencies')->orderBy('id')->get()
            ->mapWithKeys(fn ($k) => [$k->id => [
                'nama' => $k->nama,
                'bobot' => $k->bobot,
                'target' => (float) $k->target,
                'deskripsi' => $k->deskripsi,
            ]])
            ->all();
    }

    public static function level(): array
    {
        return [1 => 'Belum Memenuhi', 2 => 'Perlu Pengembangan', 3 => 'Sesuai Standar', 4 => 'Di Atas Standar', 5 => 'Sangat Unggul'];
    }

    /** Periode yang sudah dipublikasikan HR atau periode terakhir yang sudah ditutup. */
    public static function periodeLaporan(): ?object
    {
        if (Schema::hasTable('rekap_laporan') && Schema::hasTable('periode')) {
            $published = DB::table('rekap_laporan as r')
                ->join('periode as p', 'r.id_periode', '=', 'p.id')
                ->where('r.status_laporan', 'Published')
                ->orderByDesc('p.tanggal_selesai')
                ->value('p.nama_periode');

            if ($published) {
                $period = DB::table('periods')->where('nama',$published)->first();
                if ($period) {
                    return $period;
                }
            }
        }

        return DB::table('periods')->where('aktif', false)->orderByDesc('selesai')->first();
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
        foreach (array_keys(self::bobotSumber()) as $s) {
            if (! isset($baris[$s])) {
                continue;
            }
            $hasil[$s] = [
                'jumlah' => $baris[$s]->unique('id')->count(),
                'skor' => array_map(
                    fn ($k) => (float)$baris[$s]->where('competency_id',$k)->avg('skor'),
                    array_keys(self::kompetensi())
                ),
            ];
        }

        return $hasil;
    }

    /** Skor tertimbang per kompetensi dari sumber yang dipilih. */
    public static function skorKompetensi(array $sumber): array
    {
        $hasil = self::hasil();
        $bobotSumber = self::bobotSumber();$sumber = array_intersect($sumber, array_keys($hasil));
        $total = array_sum(array_intersect_key($bobotSumber, array_flip($sumber)));$skor = [];
        for ($i = 0; $i < 6; $i++) {$jumlah = 0;
            foreach ($sumber as$s) {
                $jumlah +=$hasil[$s]['skor'][$i] * $bobotSumber[$s];
            }
            $skor[] =$total ? round($jumlah / $total, 2) : 0;
        }

        return $skor;
    }

    public static function skorAkhir(): float
    {
        $skor = self::skorKompetensi(array_keys(self::hasil()));$total = 0;
        foreach (array_values(self::kompetensi()) as $i =>$k) {
            $total +=$skor[$i] *$k['bobot'] / 100;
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
        $tampil = [];$jumlah = 0;
        $nilai = 0;
        foreach (array_keys($hasil) as $s) {$n = $hasil[$s]['jumlah'];
            if (in_array($s, ['atasan', 'diri']) ||$n >= self::MINIMAL_PENILAI) {
                $tampil[self::NAMA_SUMBER[$s]] = round($rata($s), 2);
            } else {
                $jumlah +=$n;
                $nilai +=$rata($s) *$n;
            }
        }
        if ($jumlah >= self::MINIMAL_PENILAI) {$tampil['Rekan & Lainnya'] = round($nilai / $jumlah, 2);
        }

        return $tampil;
    }
}
