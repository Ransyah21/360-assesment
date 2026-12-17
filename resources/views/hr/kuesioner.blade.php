@extends('hr.layout')
@section('title', 'Bank Pertanyaan BARS 360°')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Manajemen Siklus &amp; Kuesioner</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Bank Pertanyaan &amp; Rubrik BARS 360°</h1>
        <p class="text-xs text-white/70 mt-1">Kelola indikator perilaku skala 1–5 dan validasi bukti perilaku untuk skor ekstrem.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('hr.periode') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white/85">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
            Siklus &amp; Matriks
        </a>
        <span class="text-xs font-bold">Soal {{ $periode->nama_periode }} ({{ $pertanyaanList->count() }})</span>
        <button type="button"
                onclick="document.getElementById('modalTambahSoal').classList.remove('hidden'); document.getElementById('modalTambahSoal').classList.add('flex')"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 text-teal-950 shadow-lg cursor-pointer">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Butir Pertanyaan
        </button>
    </div>
</div>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6 space-y-3">
    <div class="mb-2">
        <h2 class="text-base font-bold text-slate-900">Daftar Bank Pertanyaan BARS Aktif &amp; Draft</h2>
        <p class="text-xs text-slate-500">Setiap butir dilengkapi panduan perilaku dari level 1 hingga level 5.</p>
    </div>

    @foreach($pertanyaanList as $p)
    <div class="kartu rounded-xl bg-white p-4 border {{ $p->is_aktif ? 'border-slate-200/80' : 'border-slate-200 opacity-60' }} text-xs">
        <div class="flex flex-col md:flex-row justify-between items-start gap-4">
            <div class="space-y-2 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                        {{ $p->jenis_kompetensi }} · {{ $p->nama_kompetensi }}{{ $p->nama_divisi ? ' · '.$p->nama_divisi : '' }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-800 font-semibold text-[10px]">
                        <svg class="size-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        Wajib Bukti Perilaku jika Skor 1 atau 5
                    </span>
                </div>
                <p class="font-bold text-slate-900 text-sm">{{ $p->teks_pertanyaan }}</p>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-2 pt-1.5 text-[11px]">
                    <div class="p-2.5 rounded-lg bg-rose-50/80 border border-rose-200/80"><strong>1:</strong> {{ $p->rubrik_1 }}</div>
                    <div class="p-2.5 rounded-lg bg-amber-50/80 border border-amber-200/80"><strong>2:</strong> {{ $p->rubrik_2 }}</div>
                    <div class="p-2.5 rounded-lg bg-emerald-50/80 border border-emerald-200/80"><strong>3:</strong> {{ $p->rubrik_3 }}</div>
                    <div class="p-2.5 rounded-lg bg-teal-50/80 border border-teal-200/80"><strong>4:</strong> {{ $p->rubrik_4 }}</div>
                    <div class="p-2.5 rounded-lg bg-slate-100 border border-slate-200"><strong>5:</strong> {{ $p->rubrik_5 }}</div>
                </div>
            </div>

            <div class="flex md:flex-col gap-1.5 shrink-0">
                <form action="{{ route('hr.pertanyaan.toggle', $p->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center gap-1 w-full px-3 py-1.5 rounded-lg font-bold text-[11px] cursor-pointer {{ $p->is_aktif ? 'bg-emerald-950 text-white' : 'bg-slate-200 text-slate-700' }}">
                        @if($p->is_aktif)
                            <svg class="size-3 text-teal-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
                            Aktif
                        @else
                            Nonaktif
                        @endif
                    </button>
                </form>
                <form action="{{ route('hr.pertanyaan.delete', $p->id) }}" method="POST" onsubmit="return confirm('Hapus pertanyaan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-50 font-semibold text-[11px] cursor-pointer">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</section>

<div id="modalTambahSoal" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50 overflow-y-auto">
    <form action="{{ route('hr.pertanyaan.store') }}" method="POST" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-3 my-8 text-slate-900">
        @csrf<input type="hidden" name="id_periode" value="{{ $periode->id }}">
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Butir Pertanyaan &amp; Rubrik BARS (1–5)</h3>
            <button type="button" onclick="document.getElementById('modalTambahSoal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Pilih Kompetensi</label>
                <select name="id_kompetensi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($kompetensiList as $komp)
                        <option value="{{ $komp->id }}">[{{ $komp->jenis_kompetensi }}] {{ $komp->nama_kompetensi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi (wajib untuk kompetensi Teknis)</label>
                <select name="id_divisi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">Semua divisi (khusus Core)</option>
                    @foreach($divisiList as $d)
                        <option value="{{ $d->id }}">{{ $d->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Teks Pertanyaan Perilaku</label>
                <textarea name="teks_pertanyaan" rows="2" required class="w-full border border-slate-300 rounded-xl p-2.5" placeholder="Contoh: Bagaimana kemampuan karyawan dalam menyelesaikan konflik lintas divisi?"></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                <div><label class="font-bold text-rose-700 block mb-1">Deskripsi Rubrik Skor 1 (Sangat Kurang)</label><input type="text" name="rubrik_1" required class="w-full border border-slate-300 rounded-xl p-2"></div>
                <div><label class="font-bold text-amber-700 block mb-1">Deskripsi Rubrik Skor 2 (Berkembang)</label><input type="text" name="rubrik_2" required class="w-full border border-slate-300 rounded-xl p-2"></div>
                <div><label class="font-bold text-emerald-700 block mb-1">Deskripsi Rubrik Skor 3 (Memenuhi Standar)</label><input type="text" name="rubrik_3" required class="w-full border border-slate-300 rounded-xl p-2"></div>
                <div><label class="font-bold text-teal-700 block mb-1">Deskripsi Rubrik Skor 4 (Melampaui Standar)</label><input type="text" name="rubrik_4" required class="w-full border border-slate-300 rounded-xl p-2"></div>
                <div class="md:col-span-2"><label class="font-bold text-slate-900 block mb-1">Deskripsi Rubrik Skor 5 (Ahli / Teladan)</label><input type="text" name="rubrik_5" required class="w-full border border-slate-300 rounded-xl p-2"></div>
            </div>
            <label class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="wajib_catatan" class="accent-emerald-700">
                <span>Wajibkan catatan bukti perilaku untuk <strong>semua skor (1–5)</strong> (Skor 1 &amp; 5 otomatis wajib secara sistem).</span>
            </label>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahSoal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan ke Bank Soal</button>
        </div>
    </form>
</div>
@endsection
