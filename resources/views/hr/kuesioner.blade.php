@extends('hr.layout')
@section('title', 'Bank Pertanyaan BARS 360°')

@section('content')
<div class="px-8 pt-6 pb-8 text-white">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Konfigurasi Kuesioner & Bank Pertanyaan 360°</h1>
            <p class="text-xs text-emerald-100/75 mt-1">Kelola indikator perilaku (BARS 1–5) dan validasi bukti perilaku untuk skor ekstrem.</p>
        </div>
        <button onclick="document.getElementById('modalTambahSoal').classList.remove('hidden'); document.getElementById('modalTambahSoal').classList.add('flex')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-slate-950 shadow-lg shrink-0">
            + Tambah Butir Pertanyaan BARS
        </button>
    </div>

    <div class="flex gap-3 mt-5">
        <a href="{{ route('hr.periode') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/15">
            📅 Daftar Siklus Periode & Matriks
        </a>
        <a href="{{ route('hr.kuesioner') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500 text-slate-950">
            ⚙ Bank Pertanyaan BARS 1–5 ({{ $pertanyaanList->count() }})
        </a>
    </div>
</div>

<div class="bg-slate-50 rounded-t-3xl px-8 py-8 space-y-6 min-h-screen">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Daftar Bank Pertanyaan BARS Aktif & Draft</h2>

        @foreach($pertanyaanList as $p)
        <div class="p-4 rounded-xl border {{ $p->is_aktif ? 'border-slate-200 bg-slate-50/70' : 'border-slate-200 bg-slate-100 opacity-60' }} text-xs">
            <div class="flex justify-between items-start gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                            {{ $p->jenis_kompetensi }} • {{ $p->nama_kompetensi }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[10px]">
                            ⚠ Wajib Bukti Perilaku jika Skor 1 atau 5 (Rule V-102)
                        </span>
                    </div>
                    <p class="font-bold text-slate-900 text-sm">{{ $p->teks_pertanyaan }}</p>

                    <!-- Preview Rubrik BARS 1-5 -->
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-2 pt-2 text-[11px]">
                        <div class="p-2 rounded bg-rose-50 border border-rose-200"><strong>1:</strong> {{ $p->rubrik_1 }}</div>
                        <div class="p-2 rounded bg-amber-50 border border-amber-200"><strong>2:</strong> {{ $p->rubrik_2 }}</div>
                        <div class="p-2 rounded bg-emerald-50 border border-emerald-200"><strong>3:</strong> {{ $p->rubrik_3 }}</div>
                        <div class="p-2 rounded bg-teal-50 border border-teal-200"><strong>4:</strong> {{ $p->rubrik_4 }}</div>
                        <div class="p-2 rounded bg-slate-100 border border-slate-300"><strong>5:</strong> {{ $p->rubrik_5 }}</div>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5 shrink-0">
                    <form action="{{ route('hr.pertanyaan.toggle', $p->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full px-3 py-1.5 rounded-lg font-bold text-[11px] {{ $p->is_aktif ? 'bg-emerald-700 text-white' : 'bg-slate-300 text-slate-700' }}">
                            {{ $p->is_aktif ? '✓ Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                    <form action="{{ route('hr.pertanyaan.delete', $p->id) }}" method="POST" onsubmit="return confirm('Hapus pertanyaan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-50 font-semibold text-[11px]">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- MODAL TAMBAH PERTANYAAN BARS 1-5 -->
<div id="modalTambahSoal" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50 overflow-y-auto">
    <form action="{{ route('hr.pertanyaan.store') }}" method="POST" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-3 my-8">
        @csrf
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Butir Pertanyaan & Rubrik BARS (1–5)</h3>
            <button type="button" onclick="document.getElementById('modalTambahSoal').classList.add('hidden')" class="text-slate-400 font-bold">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Pilih Kompetensi</label>
                <select name="id_kompetensi" class="w-full border rounded-lg p-2 bg-white">
                    @foreach($kompetensiList as $komp)
                        <option value="{{ $komp->id }}">[{{ $komp->jenis_kompetensi }}] {{ $komp->nama_kompetensi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Teks Pertanyaan Perilaku</label>
                <textarea name="teks_pertanyaan" rows="2" required class="w-full border rounded-lg p-2" placeholder="Contoh: Bagaimana kemampuan karyawan dalam menyelesaikan konflik lintas divisi?"></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <div><label class="font-bold text-rose-700 block mb-1">Deskripsi Rubrik Skor 1 (Sangat Kurang)</label><input type="text" name="rubrik_1" required class="w-full border rounded-lg p-2"></div>
                <div><label class="font-bold text-amber-700 block mb-1">Deskripsi Rubrik Skor 2 (Berkembang)</label><input type="text" name="rubrik_2" required class="w-full border rounded-lg p-2"></div>
                <div><label class="font-bold text-emerald-700 block mb-1">Deskripsi Rubrik Skor 3 (Memenuhi Standar)</label><input type="text" name="rubrik_3" required class="w-full border rounded-lg p-2"></div>
                <div><label class="font-bold text-teal-700 block mb-1">Deskripsi Rubrik Skor 4 (Melampaui Standar)</label><input type="text" name="rubrik_4" required class="w-full border rounded-lg p-2"></div>
                <div class="md:col-span-2"><label class="font-bold text-slate-900 block mb-1">Deskripsi Rubrik Skor 5 (Ahli / Teladan)</label><input type="text" name="rubrik_5" required class="w-full border rounded-lg p-2"></div>
            </div>
            <label class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="wajib_catatan" class="accent-emerald-700">
                <span>Wajibkan catatan bukti perilaku untuk <strong>semua skor (1–5)</strong> (Catatan: Skor 1 & 5 otomatis wajib secara sistem).</span>
            </label>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahSoal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Simpan ke Bank Soal</button>
        </div>
    </form>
</div>
@endsection