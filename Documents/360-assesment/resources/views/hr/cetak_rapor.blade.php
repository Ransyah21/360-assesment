@php
    $routeId = request()->route('id');
    $laporan = $laporan ?? $rekap ?? $data ?? $row ?? null;
    if (! $laporan && $routeId && \Illuminate\Support\Facades\Schema::hasTable('rekap_laporan')) {
        $laporan = \Illuminate\Support\Facades\DB::table('rekap_laporan as r')
            ->join('karyawan as k', 'k.id', '=', 'r.id_karyawan')
            ->leftJoin('divisi as d', 'd.id', '=', 'k.id_divisi')
            ->where('r.id', $routeId)
            ->select('r.*', 'k.nama_lengkap', 'k.username', 'k.jabatan', 'k.foto', 'd.nama_divisi')
            ->first();
    }
    if ($laporan && \Illuminate\Support\Facades\Schema::hasTable('idp_plan')) {
        $idpRow = \Illuminate\Support\Facades\DB::table('idp_plan')
            ->where('id_karyawan', $laporan->id_karyawan ?? 0)
            ->where('id_periode', $laporan->id_periode ?? 0)
            ->orderByDesc('id')
            ->first();
        if ($idpRow) {
            $laporan->jadwal_1on1 = $idpRow->jadwal_1on1 ?? null;
            $laporan->catatan_idp = $idpRow->rencana_aksi ?? null;
        }
    }
    $periode = $periode ?? $periodeAktif ?? ($laporan && isset($laporan->id_periode)
        ? \Illuminate\Support\Facades\DB::table('periode')->where('id', $laporan->id_periode)->first()
        : null);
    $skorKompetensi = $skorKompetensi ?? ($laporan && isset($laporan->id_karyawan, $laporan->id_periode)
        ? \Illuminate\Support\Facades\DB::table('detail_jawaban as dj')
            ->join('pertanyaan_kuesioner as pk', 'pk.id', '=', 'dj.id_pertanyaan')
            ->join('aspek_kompetensi as ak', 'ak.id', '=', 'pk.id_aspek')
            ->join('penilaian_header as ph', 'ph.id', '=', 'dj.id_penilaian')
            ->where('ph.id_dinilai', $laporan->id_karyawan)
            ->where('ph.id_periode', $laporan->id_periode)
            ->where('ph.status', 'Submitted')
            ->groupBy('ak.id', 'ak.nama_aspek', 'ak.kategori')
            ->select('ak.nama_aspek', 'ak.kategori', \Illuminate\Support\Facades\DB::raw('AVG(dj.skor) as rerata'))
            ->get()
        : collect());
@endphp
@if(! $laporan)
    <div style="padding:2rem;font-family:sans-serif">Data laporan tidak ditemukan untuk ID tersebut.</div>
    @php return; @endphp
@endif
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rapor Evaluasi 360 - {{ $laporan->nama_lengkap }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #0f172a; background: #f1f5f9; }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .lembar { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
            * { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body class="py-6 px-4">
    <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between bg-emerald-950 text-white px-5 py-3.5 rounded-2xl shadow-lg">
        <div class="text-xs">
            <p class="font-bold text-teal-300">Pratinjau Cetak PDF Rapor Kinerja 360&deg;</p>
            <p class="text-white/75 mt-0.5">Klik tombol <strong>Simpan / Cetak PDF</strong> atau tekan <kbd class="px-1.5 py-0.5 bg-white/15 rounded">Ctrl+P</kbd>.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.close()" class="px-3.5 py-2 rounded-xl border border-white/20 text-xs font-semibold hover:bg-white/10 cursor-pointer">Tutup</button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-teal-300 hover:bg-teal-200 text-teal-950 text-xs font-bold cursor-pointer">Simpan / Cetak PDF</button>
        </div>
    </div>

    <div class="lembar max-w-4xl mx-auto bg-white rounded-3xl border border-slate-200 shadow-xl p-8 space-y-6">
        <header class="flex items-start justify-between border-b-2 border-emerald-950 pb-5">
            <div>
                <span class="px-2.5 py-1 rounded-md bg-emerald-950 text-teal-200 text-[10px] font-bold uppercase tracking-wider">SIKAP &middot; Enterprise Performance Suite</span>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-2">Laporan Evaluasi Kinerja 360&deg; &amp; IDP</h1>
                <p class="text-xs text-slate-500 mt-0.5">Sistem Informasi Kinerja &amp; Apresiasi Pegawai &mdash; Rahasia &amp; Terkalibrasi</p>
            </div>
            <div class="text-right text-xs">
                <p class="text-slate-400 uppercase text-[10px] font-bold">Periode Evaluasi</p>
                <p class="font-extrabold text-emerald-900 text-sm">{{ $periode->nama_periode ?? '-' }}</p>
                @if($periode)
                    <p class="text-slate-500 text-[11px]">{{ $periode->tanggal_mulai }} s.d. {{ $periode->tanggal_selesai }}</p>
                @endif
            </div>
        </header>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <div class="md:col-span-2 flex items-center gap-4">
                @if(!empty($laporan->foto))
                    <img src="{{ asset('storage/' . $laporan->foto) }}" alt="{{ $laporan->nama_lengkap }}" class="size-16 rounded-2xl object-cover border border-slate-300 shrink-0">
                @else
                    <div class="size-16 rounded-2xl bg-emerald-950 text-teal-200 font-extrabold text-lg flex items-center justify-center shrink-0">
                        {{ strtoupper(mb_substr($laporan->nama_lengkap, 0, 2)) }}
                    </div>
                @endif
                <div class="text-xs space-y-0.5">
                    <span class="px-2 py-0.5 rounded bg-emerald-950 text-teal-200 font-mono text-[11px] font-bold">{{ $laporan->username }}</span>
                    <h2 class="text-lg font-extrabold text-slate-900 pt-0.5">{{ $laporan->nama_lengkap }}</h2>
                    <p class="text-slate-600 font-medium">{{ $laporan->jabatan }} &middot; Divisi {{ $laporan->nama_divisi }}</p>
                </div>
            </div>
            <div class="rounded-xl bg-emerald-950 text-white p-3.5 flex flex-col justify-center items-end">
                <span class="text-[10px] uppercase tracking-wider text-teal-300 font-semibold">Indeks Skor Akhir</span>
                <div class="flex items-baseline gap-1 mt-0.5">
                    <span class="text-3xl font-extrabold">{{ number_format((float) $laporan->total_skor_akhir, 2) }}</span>
                    <span class="text-xs text-white/60">/ 5.00</span>
                </div>
                <span class="mt-1 px-2 py-0.5 rounded-full bg-teal-300 text-teal-950 text-[10px] font-extrabold">
                    {{ $laporan->kategori_predikat ?: 'Belum Terkalibrasi' }}
                </span>
            </div>
        </section>

        <section class="grid grid-cols-4 gap-3 text-center text-xs">
            <div class="rounded-xl border border-slate-200 p-3">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Self (10%)</span>
                <strong class="text-base font-extrabold text-slate-900 mt-1 block">{{ number_format((float) $laporan->skor_self, 2) }}</strong>
            </div>
            <div class="rounded-xl border border-slate-200 p-3">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Atasan (40%)</span>
                <strong class="text-base font-extrabold text-slate-900 mt-1 block">{{ number_format((float) $laporan->skor_atasan, 2) }}</strong>
            </div>
            <div class="rounded-xl border border-slate-200 p-3">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Rekan Kerja (30%)</span>
                <strong class="text-base font-extrabold text-slate-900 mt-1 block">{{ number_format((float) $laporan->skor_peer, 2) }}</strong>
            </div>
            <div class="rounded-xl border border-slate-200 p-3">
                <span class="text-[10px] uppercase text-slate-400 font-bold block">Bawahan (20%)</span>
                <strong class="text-base font-extrabold text-slate-900 mt-1 block">{{ number_format((float) $laporan->skor_subordinate, 2) }}</strong>
            </div>
        </section>

        <section>
            <h3 class="text-sm font-extrabold text-slate-900 mb-2.5">Rincian Skor per Kompetensi</h3>
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200 text-[11px] uppercase text-slate-600 font-bold">
                            <th class="py-2.5 px-3.5">Aspek Kompetensi</th>
                            <th class="py-2.5 px-3.5 w-28">Kategori</th>
                            <th class="py-2.5 px-3.5 w-24 text-right">Rerata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($skorKompetensi as $sk)
                            <tr>
                                <td class="py-2.5 px-3.5 font-semibold text-slate-800">{{ $sk->nama_aspek }}</td>
                                <td class="py-2.5 px-3.5 text-slate-500">{{ $sk->kategori }}</td>
                                <td class="py-2.5 px-3.5 text-right font-extrabold text-emerald-900">{{ number_format((float) $sk->rerata, 2) }} / 5.00</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 px-3.5 text-center text-slate-400">Belum ada rincian jawaban kuesioner pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-2 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold text-emerald-950">Individual Development Plan (IDP) &amp; Sesi 1-on-1</h3>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-950 text-teal-200 text-[11px] font-bold">
                    Jadwal 1-on-1: {{ $laporan->jadwal_1on1 ? \Carbon\Carbon::parse($laporan->jadwal_1on1)->format('d M Y, H:i') . ' WIB' : 'Belum Dijadwalkan' }}
                </span>
            </div>
            <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $laporan->catatan_idp ?: 'Belum ada catatan rencana pengembangan khusus dari HR / Atasan.' }}</p>
        </section>

        <footer class="pt-4 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-400">
            <span>Dicetak melalui Sistem SIKAP 360&deg; &middot; {{ now()->format('d M Y H:i') }} WIB</span>
            <span>Dokumen Sah Evaluasi Internal</span>
        </footer>
    </div>
</body>
</html>