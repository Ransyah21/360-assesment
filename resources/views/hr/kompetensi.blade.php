@extends('hr.layout')
@section('title', 'Direktori & Matriks Kompetensi')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Pemetaan Standar Talenta</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Direktori &amp; Matriks Kompetensi</h1>
        <p class="text-xs text-white/70 mt-1">Kelola kamus kompetensi Core (semua divisi) &amp; Teknis (khusus per divisi) beserta bobot penilaiannya.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('hr.kompetensi.export') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white">
            <svg class="size-4 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Ekspor Kamus CSV
        </a>
        <button type="button"
                onclick="document.getElementById('modalTambahKompetensi').classList.remove('hidden'); document.getElementById('modalTambahKompetensi').classList.add('flex')"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 text-teal-950 shadow-lg cursor-pointer">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Kompetensi
        </button>
    </div>
</div>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">Kamus Kompetensi Terdaftar ({{ $kompetensiList->count() }})</h2>
        <p class="text-xs text-slate-500">Standar penilaian perilaku yang digunakan pada formulir kuesioner 360°.</p>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white border border-slate-200/70">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] uppercase text-slate-500 font-bold">
                    <th class="py-3 px-4">Nama Kompetensi</th>
                    <th class="py-3 px-4">Jenis</th>
                    <th class="py-3 px-4">Cakupan Divisi</th>
                    <th class="py-3 px-4">Bobot (%)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($kompetensiList as $komp)
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3.5 px-4 font-bold text-slate-900">{{ $komp->nama_kompetensi }}</td>
                    <td class="py-3.5 px-4">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $komp->jenis_kompetensi === 'Core' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                            {{ $komp->jenis_kompetensi }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-slate-600">{{ $komp->nama_divisi ?? 'Seluruh Divisi (Universal)' }}</td>
                    <td class="py-3.5 px-4 font-extrabold text-slate-900">{{ $komp->bobot_persen }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="panel rounded-2xl bg-amber-300 text-amber-950 p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div class="flex items-start gap-3">
        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-amber-950/10">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        </span>
        <div>
            <h3 class="text-sm font-extrabold">Aturan Pemicu Individual Development Plan (IDP 6 Pekan)</h3>
            <p class="text-xs text-amber-950/80 mt-0.5">
                Karyawan dengan rerata kompetensi <strong>&lt; 3.00</strong> atau selisih (gap) skor Self vs Penilai Lain <strong>&gt; 0.30 poin</strong> otomatis ditandai sebagai kandidat IDP pada halaman Rekap Laporan 360°.
            </p>
        </div>
    </div>
    <a href="{{ route('hr.laporan') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-950 hover:bg-amber-900 text-amber-50 text-xs font-bold shrink-0">
        Cek Kandidat IDP di Laporan
        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
    </a>
</section>

<div id="modalTambahKompetensi" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.kompetensi.store') }}" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Kompetensi Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahKompetensi').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Nama Kompetensi</label>
                <input type="text" name="nama_kompetensi" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Jenis Kompetensi</label>
                <select name="jenis_kompetensi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="Core">Core (Berlaku untuk Semua Divisi)</option>
                    <option value="Teknis">Teknis (Khusus Divisi Tertentu)</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi (Jika Jenis Teknis)</label>
                <select name="id_divisi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Bobot Persentase (%)</label>
                <input type="number" step="0.1" name="bobot_persen" value="20" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahKompetensi').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan Kompetensi</button>
        </div>
    </form>
</div>
@endsection
