@extends('hr.layout')
@section('title', 'Rekap Laporan 360° & Publikasi')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Pelaporan, Kalibrasi &amp; Tindak Lanjut IDP</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Rekap Laporan 360° &amp; Publikasi</h1>
        <p class="text-xs text-white/70 mt-1">Hitung agregasi skor dengan perlindungan anonimitas (&lt; 3 rater digabung ke "Rekan &amp; Lainnya") dan kelola IDP 6 pekan.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <form action="{{ route('hr.laporan.hitung') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold bg-amber-300 hover:bg-amber-200 text-amber-950 shadow-lg cursor-pointer">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                Hitung Ulang Skor
            </button>
        </form>

        <a href="{{ route('hr.laporan.export') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white">
            <svg class="size-4 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Unduh CSV
        </a>

        <form action="{{ route('hr.laporan.publikasi') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 text-teal-950 shadow-lg cursor-pointer">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                Publikasikan Semua
            </button>
        </form>
    </div>
</div>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">Rekapitulasi Skor Akhir 360° &amp; Status IDP</h2>
        <p class="text-xs text-slate-500">Klik tombol "Hitung Ulang Skor" di atas setiap kali ada data penilaian baru dari karyawan.</p>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white border border-slate-200/70">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] uppercase text-slate-500 font-bold">
                    <th class="py-3 px-4">Karyawan &amp; Jabatan</th>
                    <th class="py-3 px-4">Divisi</th>
                    <th class="py-3 px-4">Self vs Lainnya</th>
                    <th class="py-3 px-4">Skor Akhir 360°</th>
                    <th class="py-3 px-4">Status &amp; IDP (6 Pekan)</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($karyawanList as $r)
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3.5 px-4">
                        <p class="font-bold text-slate-900">{{ $r->nama_lengkap }}</p>
                        <p class="text-[11px] text-slate-400">{{ $r->jabatan }}</p>
                    </td>
                    <td class="py-3.5 px-4 font-semibold text-slate-600">{{ $r->nama_divisi }}</td>
                    <td class="py-3.5 px-4 text-slate-600">
                        @if($r->id_rekap)
                            Self: <strong>{{ $r->skor_self }}</strong> · Lainnya: <strong>{{ $r->skor_others }}</strong>
                            <span class="text-[10px] {{ $r->gap_skor > 0.30 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">(Gap {{ $r->gap_skor }})</span>
                        @else
                            <span class="text-slate-400 italic">Belum dikalkulasi</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 font-extrabold text-sm text-slate-900">
                        {{ $r->total_skor_akhir ?? '—' }}
                    </td>
                    <td class="py-3.5 px-4 space-x-1">
                        @if($r->id_rekap)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $r->status_laporan === 'Published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $r->status_laporan }}
                            </span>
                            @if($r->status_idp && $r->status_idp !== 'Not Required')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                    IDP ({{ $r->status_idp }})
                                </span>
                            @endif
                        @else
                            <span class="text-[11px] text-slate-400">Menunggu Kalkulasi</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right">
                        @if($r->id_rekap)
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <button type="button" onclick='bukaModalKalibrasi(@json($r))'
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-950 hover:bg-emerald-900 text-white font-semibold text-[11px] cursor-pointer">
                                    <svg class="size-3.5 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Kalibrasi &amp; 1-on-1
                                </button>
                                <a href="{{ route('hr.laporan.cetak', $r->id_rekap) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                    PDF
                                </a>
                            </div>
                        @else
                            <span class="text-[11px] text-slate-400">Klik Hitung Ulang</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div id="modalKalibrasi" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form id="formKalibrasi" method="POST" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        <div class="flex justify-between items-start border-b border-slate-200 pb-3">
            <div>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">RAPOR 360° &amp; ANONIMITAS TERJAGA</span>
                <h3 id="kalNama" class="text-lg font-bold text-slate-900 mt-1">Nama Karyawan</h3>
                <p id="kalPemicuIdp" class="text-xs text-rose-600 font-semibold"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKalibrasi').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
        </div>

        <div class="grid grid-cols-3 gap-3 text-center text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-slate-500">Skor Self</p>
                <p id="kalSelf" class="text-xl font-extrabold text-slate-800">0.00</p>
            </div>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                <p class="text-emerald-800 font-semibold">Skor Akhir 360°</p>
                <p id="kalTotal" class="text-xl font-extrabold text-emerald-900">0.00</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-slate-500">Skor Penilai Lain</p>
                <p id="kalOthers" class="text-xl font-extrabold text-slate-800">0.00</p>
            </div>
        </div>

        <div class="border border-slate-200 rounded-xl overflow-hidden text-xs">
            <div class="bg-slate-100 px-4 py-2 font-bold text-slate-700">Agregasi Sumber Penilai (Privasi Minimal 3 Penilai Terjaga)</div>
            <div id="kalBreakdown" class="divide-y divide-slate-100"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Status Rapor</label>
                <select id="kalStatus" name="status_laporan" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="HR Review">HR Review</option>
                    <option value="Published">Published (Rilis ke Karyawan)</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Jadwal Sesi 1-on-1 (Opsional)</label>
                <input type="datetime-local" id="kalJadwal" name="jadwal_1on1" class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Catatan Kalibrasi HR</label>
                <textarea id="kalCatatan" name="catatan_kalibrasi" rows="2" class="w-full border border-slate-300 rounded-xl p-2.5" placeholder="Tulis catatan kalibrasi hasil 360°..."></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Rencana Aksi IDP (6 Pekan)</label>
                <textarea id="kalRencana" name="rencana_aksi" rows="2" class="w-full border border-slate-300 rounded-xl p-2.5" placeholder="Isi target pengembangan 6 pekan bersama atasan langsung..."></textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalKalibrasi').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Tutup</button>
            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">
                <svg class="size-3.5 text-teal-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                Simpan Kalibrasi &amp; Jadwal 1-on-1
            </button>
        </div>
    </form>
</div>

<script>
    function bukaModalKalibrasi(data) {
        document.getElementById('formKalibrasi').action = '/hr/laporan/' + data.id_rekap + '/kalibrasi';
        document.getElementById('kalNama').innerText = data.nama_lengkap + ' — ' + data.jabatan;
        document.getElementById('kalPemicuIdp').innerText = data.pemicu ? 'Pemicu IDP Otomatis: ' + data.pemicu : '';
        document.getElementById('kalSelf').innerText = data.skor_self;
        document.getElementById('kalTotal').innerText = data.total_skor_akhir;
        document.getElementById('kalOthers').innerText = data.skor_others;
        document.getElementById('kalStatus').value = data.status_laporan || 'HR Review';
        document.getElementById('kalCatatan').value = data.catatan_kalibrasi || '';
        document.getElementById('kalRencana').value = data.rencana_aksi || '';

        let html = '';
        if (data.detail_sumber && data.detail_sumber.length > 0) {
            data.detail_sumber.forEach(s => {
                let badge = s.sumber_penilaian === 'Rekan & Lainnya'
                    ? '<span class="text-[10px] text-amber-700 ml-1">(Digabung otomatis karena &lt; 3 penilai)</span>'
                    : '';
                html += `<div class="px-4 py-2 flex justify-between">
                            <span><strong>${s.sumber_penilaian}</strong>${badge}</span>
                            <span class="font-bold">${s.rata_rata_skor}</span>
                         </div>`;
            });
        } else {
            html = '<div class="px-4 py-2 text-slate-400">Belum ada rincian sumber.</div>';
        }
        document.getElementById('kalBreakdown').innerHTML = html;

        document.getElementById('modalKalibrasi').classList.remove('hidden');
        document.getElementById('modalKalibrasi').classList.add('flex');
    }
</script>
@endsection

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Evaluasi 360° — {{ $rapor->nama_lengkap }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-slate-900 p-10 max-w-3xl mx-auto">
    <div class="flex justify-between items-center border-b-2 border-emerald-900 pb-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-emerald-950">RAPOR EVALUASI KINERJA 360°</h1>
            <p class="text-xs text-slate-500">SIKAP — Sistem Informasi Kinerja &amp; Apresiasi Pegawai · {{ $rapor->nama_periode }}</p>
        </div>
        <button onclick="window.print()" class="print:hidden inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-950 text-white text-xs font-bold rounded-lg cursor-pointer">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-xl border mb-6">
        <div><span class="text-slate-500">Nama Karyawan:</span> <strong>{{ $rapor->nama_lengkap }}</strong></div>
        <div><span class="text-slate-500">Divisi:</span> <strong>{{ $rapor->nama_divisi }}</strong></div>
        <div><span class="text-slate-500">Jabatan:</span> <strong>{{ $rapor->jabatan }}</strong></div>
        <div><span class="text-slate-500">Status Laporan:</span> <strong>{{ $rapor->status_laporan }}</strong></div>
    </div>

    <div class="grid grid-cols-3 gap-4 text-center mb-6">
        <div class="p-4 border rounded-xl">
            <p class="text-xs text-slate-500">Skor Self Assessment</p>
            <p class="text-2xl font-extrabold mt-1">{{ $rapor->skor_self }}</p>
        </div>
        <div class="p-4 border-2 border-emerald-800 bg-emerald-50 rounded-xl">
            <p class="text-xs text-emerald-900 font-bold">SKOR AKHIR 360°</p>
            <p class="text-3xl font-extrabold text-emerald-950 mt-1">{{ $rapor->total_skor_akhir }}</p>
        </div>
        <div class="p-4 border rounded-xl">
            <p class="text-xs text-slate-500">Rerata Penilai Lain</p>
            <p class="text-2xl font-extrabold mt-1">{{ $rapor->skor_others }}</p>
        </div>
    </div>

    <h2 class="text-sm font-bold mb-2">Rincian Agregasi Penilai (Anonimitas Terlindungi)</h2>
    <table class="w-full text-xs border-collapse border mb-6">
        <thead>
            <tr class="bg-slate-100">
                <th class="border p-2.5 text-left">Sumber Penilaian</th>
                <th class="border p-2.5 text-center">Rata-rata Skor</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detailSumber as $d)
            <tr>
                <td class="border p-2.5">{{ $d->sumber_penilaian }}</td>
                <td class="border p-2.5 text-center font-bold">{{ $d->rata_rata_skor }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($rapor->catatan_kalibrasi)
    <div class="p-4 bg-slate-50 border rounded-xl text-xs mb-4">
        <p class="font-bold mb-1">Catatan Kalibrasi HR:</p>
        <p>{{ $rapor->catatan_kalibrasi }}</p>
    </div>
    @endif

    @if($idp)
    <div class="p-4 bg-amber-50 border border-amber-300 rounded-xl text-xs">
        <p class="font-bold text-amber-900 mb-1">Rencana Pengembangan Individu (IDP — 6 Pekan):</p>
        <p><strong>Pemicu:</strong> {{ $idp->pemicu }}</p>
        <p><strong>Rencana Aksi:</strong> {{ $idp->rencana_aksi ?? 'Dijadwalkan bersama Atasan Langsung' }}</p>
    </div>
    @endif
</body>
</html>
