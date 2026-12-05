@extends('hr.layout')
@section('title', 'Direktori & Matriks Kompetensi')

@section('content')
<div class="px-8 pt-6 pb-8 text-white">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-bold">• Pemetaan Standar Talenta</p>
            <h1 class="text-2xl font-bold mt-1">Direktori & Matriks Kompetensi Organisasi</h1>
            <p class="text-xs text-emerald-100/75 mt-1">Kelola kamus kompetensi Core (semua divisi) & Teknis (khusus per divisi) serta pantau matriks pemenuhan.</p>
        </div>
        <div class="flex gap-2.5">
            <button onclick="document.getElementById('modalTambahKompetensi').classList.remove('hidden'); document.getElementById('modalTambahKompetensi').classList.add('flex')"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-slate-950 shadow-lg">
                + Tambah Kompetensi
            </button>
            <a href="{{ route('hr.kompetensi.export') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15">
                📥 Ekspor Kamus (CSV/Excel)
            </a>
        </div>
    </div>
</div>

<div class="bg-slate-50 rounded-t-3xl px-8 py-8 space-y-8 min-h-screen">
    <!-- DAFTAR KAMUS KOMPETENSI AKTIF -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
        <h2 class="text-base font-bold text-slate-900 mb-4">Kamus Kompetensi Terdaftar ({{ $kompetensiList->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-400 font-bold">
                        <th class="py-3 px-3">Nama Kompetensi</th>
                        <th class="py-3 px-3">Jenis</th>
                        <th class="py-3 px-3">Cakupan Divisi</th>
                        <th class="py-3 px-3">Bobot (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($kompetensiList as $komp)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-3 font-bold text-slate-900">{{ $komp->nama_kompetensi }}</td>
                        <td class="py-3.5 px-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $komp->jenis_kompetensi === 'Core' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700' }}">
                                {{ $komp->jenis_kompetensi }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3 text-slate-600">{{ $komp->nama_divisi ?? 'Seluruh Divisi (Universal)' }}</td>
                        <td class="py-3.5 px-3 font-extrabold text-slate-800">{{ $komp->bobot_persen }}%</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- PANEL ATURAN PEMICU IDP -->
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-amber-900">💡 Aturan Pemicu Individual Development Plan (IDP 6 Pekan)</h3>
            <p class="text-xs text-amber-800 mt-1">
                Karyawan dengan rerata kompetensi <strong>&lt; 3.00</strong> ATAU selisih (gap) skor Self vs Penilai Lain <strong>&gt; 0.30 poin</strong> otomatis ditandai sebagai kandidat IDP pada halaman Rekap Laporan 360°.
            </p>
        </div>
        <a href="{{ route('hr.laporan') }}" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0">
            Cek Kandidat IDP di Laporan →
        </a>
    </div>
</div>

<!-- MODAL TAMBAH KOMPETENSI -->
<div id="modalTambahKompetensi" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.kompetensi.store') }}" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        @csrf
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Kompetensi Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahKompetensi').classList.add('hidden')" class="text-slate-400 font-bold">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Nama Kompetensi</label>
                <input type="text" name="nama_kompetensi" required class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label class="font-bold block mb-1">Jenis Kompetensi</label>
                <select name="jenis_kompetensi" class="w-full border rounded-lg p-2 bg-white">
                    <option value="Core">Core (Berlaku untuk Semua Divisi)</option>
                    <option value="Teknis">Teknis (Khusus Divisi Tertentu)</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi (Jika Jenis Teknis)</label>
                <select name="id_divisi" class="w-full border rounded-lg p-2 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Bobot Persentase (%)</label>
                <input type="number" step="0.1" name="bobot_persen" value="20" required class="w-full border rounded-lg p-2">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahKompetensi').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Simpan Kompetensi</button>
        </div>
    </form>
</div>
@endsection