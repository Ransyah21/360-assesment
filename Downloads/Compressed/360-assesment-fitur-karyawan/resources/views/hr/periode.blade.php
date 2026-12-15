@extends('hr.layout')
@section('title', 'Periode Penilaian & Konfigurasi')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Manajemen Siklus, Kuesioner &amp; Kompetensi</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Periode Penilaian &amp; Konfigurasi 360°</h1>
        <p class="text-xs text-white/70 mt-1">Atur jadwal pembukaan periode, bobot jenis kompetensi &amp; rater, serta kamus standar kompetensi.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button"
                onclick="document.getElementById('modalBuatPeriode').classList.remove('hidden'); document.getElementById('modalBuatPeriode').classList.add('flex')"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 text-teal-950 shadow-lg cursor-pointer">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Buat Periode Baru
        </button>
    </div>
</div>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">Daftar Siklus Periode Evaluasi</h2>
        <p class="text-xs text-slate-500">Aktifkan periode untuk membuka pengisian di portal karyawan. Tugas penilai dibuat otomatis.</p>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white border border-slate-200/70">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] uppercase text-slate-500 font-bold">
                    <th class="py-3 px-4">Nama Periode</th>
                    <th class="py-3 px-4">Rentang Tanggal</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi Manajemen</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($daftarPeriode as $p)
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3.5 px-4 font-bold text-slate-900">{{ $p->nama_periode }}</td>
                    <td class="py-3.5 px-4 text-slate-600">{{ $p->tanggal_mulai }} s.d. {{ $p->tanggal_selesai }}</td>
                    <td class="py-3.5 px-4">
                        <span class="px-2.5 py-1 rounded-full font-bold text-[11px]
                            {{ $p->status === 'Active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                            {{ $p->status }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right">
                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                            <a href="{{ route('hr.kuesioner', ['periode' => $p->id]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-950 text-white font-semibold">Bank Pertanyaan</a>
                            <form action="{{ route('hr.periode.toggle', $p->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer">
                                    {{ $p->status === 'Active' ? 'Tutup Periode' : 'Aktifkan Periode' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<form action="{{ route('hr.bobot.update') }}" method="POST" class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    @csrf
    <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Pengaturan Bobot Penilaian Dinamis</h2>
            <p class="text-xs text-slate-500">Sesuaikan persentase bobot jenis kompetensi &amp; sumber penilai (otomatis diterapkan saat hitung rekap 360°).</p>
        </div>
        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-950 hover:bg-emerald-900 text-white text-xs font-bold cursor-pointer">
            <svg class="size-3.5 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Simpan Pengaturan Bobot
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="p-4 rounded-xl bg-white border border-slate-200/70 space-y-2.5">
            <h3 class="text-sm font-bold text-emerald-900 pb-1">Bobot Jenis Kompetensi (Total 100%)</h3>
            @foreach(['Core', 'Teknis'] as $jenis)
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 flex justify-between items-center">
                <span class="font-semibold text-slate-800">Kompetensi {{ $jenis }}</span>
                <div class="flex items-center gap-1.5">
                    <input type="number" step="0.1" name="bobot[{{ $jenis }}]" value="{{ $bobotList[$jenis]->persentase ?? 50 }}"
                           class="w-20 text-right font-bold bg-white border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <span class="font-semibold text-slate-500">%</span>
                </div>
            </div>
            @endforeach
        </div>

        <div class="p-4 rounded-xl bg-white border border-slate-200/70 space-y-2.5">
            <h3 class="text-sm font-bold text-slate-900 pb-1">Bobot Sumber Penilai / Rater (Total 100%)</h3>
            @foreach(['Atasan', 'Rekan Setim', 'Bawahan', 'Lintas Divisi', 'Self'] as $sumber)
            <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/70 flex justify-between items-center">
                <span class="font-semibold text-slate-800">{{ $sumber }}</span>
                <div class="flex items-center gap-1.5">
                    <input type="number" step="0.1" name="bobot[{{ $sumber }}]" value="{{ $bobotList[$sumber]->persentase ?? 20 }}"
                           class="w-20 text-right font-bold bg-white border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <span class="font-semibold text-slate-500">%</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</form>

<section id="kamus-kompetensi" class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Direktori &amp; Kamus Kompetensi ({{ $kompetensiList->count() }})</h2>
            <p class="text-xs text-slate-500">Daftar kompetensi Core (semua divisi) &amp; Teknis (khusus per divisi) beserta bobot masing-masing kompetensi.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('hr.kompetensi.export') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-slate-200/70 border border-slate-300 text-slate-700">
                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Ekspor Kamus CSV
            </a>
            <button type="button"
                    onclick="document.getElementById('modalTambahKompetensi').classList.remove('hidden'); document.getElementById('modalTambahKompetensi').classList.add('flex')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-950 hover:bg-emerald-900 text-white cursor-pointer">
                <svg class="size-3.5 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Kompetensi
            </button>
        </div>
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
                    <td class="py-3.5 px-4 font-bold text-slate-900">{{ rtrim(rtrim(number_format((float) $komp->bobot_persen, 2, '.', ''), '0'), '.') }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div id="modalBuatPeriode" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.periode.store') }}" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 class="text-base font-bold text-slate-900">Buat Periode Evaluasi Baru</h3>
            <button type="button" onclick="document.getElementById('modalBuatPeriode').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Nama Periode (Misal: Q4 2026)</label>
                <input type="text" name="nama_periode" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" required class="w-full border border-slate-300 rounded-xl p-2.5">
                </div>
                <div>
                    <label class="font-bold block mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" required class="w-full border border-slate-300 rounded-xl p-2.5">
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Status Awal</label>
                <select name="status" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="Draft">Draft</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalBuatPeriode').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan Periode</button>
        </div>
    </form>
</div>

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
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Jenis Kompetensi</label>
                    <select name="jenis_kompetensi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                        <option value="Core">Core (Semua Divisi)</option>
                        <option value="Teknis">Teknis (Khusus Divisi)</option>
                    </select>
                </div>
                <div>
                    <label class="font-bold block mb-1">Bobot (%)</label>
                    <input type="number" step="0.1" name="bobot_persen" value="15" required class="w-full border border-slate-300 rounded-xl p-2.5">
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi (Jika Jenis Teknis)</label>
                <select name="id_divisi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahKompetensi').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan Kompetensi</button>
        </div>
    </form>
</div>
@endsection
