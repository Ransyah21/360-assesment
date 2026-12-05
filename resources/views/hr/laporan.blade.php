@extends('hr.layout')
@section('title', 'Rekap Laporan 360° & Publikasi')

@section('content')
<div class="px-8 pt-6 pb-8 text-white">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-bold">• Modul Pelaporan, Kalibrasi & Tindak Lanjut IDP</p>
            <h1 class="text-2xl font-bold mt-1">Rekap Laporan 360° & Publikasi Individual</h1>
            <p class="text-xs text-emerald-100/75 mt-1">Hitung agregasi skor dengan perlindungan anonimitas (&lt; 3 rater digabung ke "Rekan & Lainnya"), kelola IDP 6 pekan, dan publikasikan rapor.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <form action="{{ route('hr.laporan.hitung') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-amber-400 hover:bg-amber-300 text-slate-950 shadow-lg">
                    🔄 Hitung Ulang Skor (BR-08)
                </button>
            </form>

            <a href="{{ route('hr.laporan.export') }}" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15">
                📥 Unduh Rekap CSV
            </a>

            <form action="{{ route('hr.laporan.publikasi') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-slate-950 shadow-lg">
                    🚀 Publikasikan Semua Laporan
                </button>
            </form>
        </div>
    </div>
</div>

<div class="bg-slate-50 rounded-t-3xl px-8 py-8 min-h-screen">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
        <div class="flex justify-between items-center mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Rekapitulasi Skor Akhir 360° & Status IDP</h2>
                <p class="text-xs text-slate-500">Klik tombol "Hitung Ulang Skor (BR-08)" di atas jika data penilaian baru masuk.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-400 font-bold">
                        <th class="py-3 px-3">Karyawan & Jabatan</th>
                        <th class="py-3 px-3">Divisi</th>
                        <th class="py-3 px-3">Self vs Lainnya</th>
                        <th class="py-3 px-3">Skor Akhir 360°</th>
                        <th class="py-3 px-3">Status & IDP (6 Pekan)</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($karyawanList as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-3">
                            <p class="font-bold text-slate-900">{{ $r->nama_lengkap }}</p>
                            <p class="text-[11px] text-slate-400">{{ $r->jabatan }}</p>
                        </td>
                        <td class="py-3.5 px-3 font-semibold text-slate-600">{{ $r->nama_divisi }}</td>
                        <td class="py-3.5 px-3 text-slate-600">
                            @if($r->id_rekap)
                                Self: <strong>{{ $r->skor_self }}</strong> • Lainnya: <strong>{{ $r->skor_others }}</strong>
                                <span class="text-[10px] {{ $r->gap_skor > 0.30 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">(Gap {{ $r->gap_skor }})</span>
                            @else
                                <span class="text-slate-400 italic">Belum dikalkulasi</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 font-extrabold text-sm text-slate-900">
                            {{ $r->total_skor_akhir ?? '—' }}
                        </td>
                        <td class="py-3.5 px-3 space-x-1">
                            @if($r->id_rekap)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $r->status_laporan === 'Published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $r->status_laporan }}
                                </span>
                                @if($r->status_idp && $r->status_idp !== 'Not Required')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                        ⚠ IDP ({{ $r->status_idp }})
                                    </span>
                                @endif
                            @else
                                <span class="text-[11px] text-slate-400">Menunggu Kalkulasi</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-right space-x-1">
                            @if($r->id_rekap)
                                <button onclick='bukaModalKalibrasi(@json($r))'
                                        class="px-3 py-1.5 rounded-lg bg-emerald-900 hover:bg-emerald-800 text-white font-semibold text-[11px]">
                                    📄 Kalibrasi & 1-on-1
                                </button>
                                <a href="{{ route('hr.laporan.cetak', $r->id_rekap) }}" target="_blank"
                                   class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    🖨 PDF
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">Klik Hitung Ulang</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL KALIBRASI & SESI 1-ON-1 / IDP -->
<div id="modalKalibrasi" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
    <form id="formKalibrasi" method="POST" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4">
        @csrf
        <div class="flex justify-between items-start border-b pb-3">
            <div>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">RAPOR 360° & ANONIMITAS BR-08</span>
                <h3 id="kalNama" class="text-lg font-bold text-slate-900 mt-1">Nama Karyawan</h3>
                <p id="kalPemicuIdp" class="text-xs text-rose-600 font-semibold"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKalibrasi').classList.add('hidden')" class="text-slate-400 font-bold text-lg">✕</button>
        </div>

        <div class="grid grid-cols-3 gap-3 text-center text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border">
                <p class="text-slate-500">Skor Self</p>
                <p id="kalSelf" class="text-xl font-extrabold text-slate-800">0.00</p>
            </div>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                <p class="text-emerald-700">Skor Akhir 360°</p>
                <p id="kalTotal" class="text-xl font-extrabold text-emerald-800">0.00</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border">
                <p class="text-slate-500">Skor Penilai Lain</p>
                <p id="kalOthers" class="text-xl font-extrabold text-slate-800">0.00</p>
            </div>
        </div>

        <!-- Breakdown Sumber Anonim -->
        <div class="border rounded-xl overflow-hidden text-xs">
            <div class="bg-slate-100 px-4 py-2 font-bold text-slate-700">Agregasi Sumber Penilai (Privasi Threshold 3 Terjaga)</div>
            <div id="kalBreakdown" class="divide-y"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Status Rapor</label>
                <select id="kalStatus" name="status_laporan" class="w-full border rounded-lg p-2 bg-white">
                    <option value="HR Review">HR Review</option>
                    <option value="Published">Published (Rilis ke Karyawan)</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Jadwal Sesi 1-on-1 (Opsional)</label>
                <input type="datetime-local" id="kalJadwal" name="jadwal_1on1" class="w-full border rounded-lg p-2">
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Catatan Kalibrasi HR</label>
                <textarea id="kalCatatan" name="catatan_kalibrasi" rows="2" class="w-full border rounded-lg p-2" placeholder="Tulis catatan kalibrasi hasil 360°..."></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="font-bold block mb-1">Rencana Aksi IDP (6 Pekan)</label>
                <textarea id="kalRencana" name="rencana_aksi" rows="2" class="w-full border rounded-lg p-2" placeholder="Isi target pengembangan 6 pekan bersama atasan langsung..."></textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalKalibrasi').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Tutup</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">💾 Simpan Kalibrasi & Jadwal 1-on-1</button>
        </div>
    </form>
</div>

<script>
    function bukaModalKalibrasi(data) {
        document.getElementById('formKalibrasi').action = '/hr/laporan/' + data.id_rekap + '/kalibrasi';
        document.getElementById('kalNama').innerText = data.nama_lengkap + ' — ' + data.jabatan;
        document.getElementById('kalPemicuIdp').innerText = data.pemicu ? '⚠ Pemicu IDP Otomatis: ' + data.pemicu : '';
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
            html = '<div class="px-4 py-2 text-slate-400">Belum ada breakdown sumber.</div>';
        }
        document.getElementById('kalBreakdown').innerHTML = html;

        document.getElementById('modalKalibrasi').classList.remove('hidden');
        document.getElementById('modalKalibrasi').classList.add('flex');
    }
</script>
@endsection