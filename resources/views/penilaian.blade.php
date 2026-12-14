@extends('layouts.app')
@section('title', 'Penilaian 360')
@section('subjudul', 'Identitas penilai dirahasiakan')

@section('content')
@php
    $daftarPenugasan = collect($penugasan ?? [])->map(function ($item, $key) {
        $obj = (object) $item;
        $obj->id = $key;
        return $obj;
    })->values();

    $daftarSelesai = collect($selesai ?? [])->map(fn ($v) => (int) $v)->all();
    $aktif = $id ? $daftarPenugasan->firstWhere('id', (int) $id) : null;

    $idxAktif = $aktif ? $daftarPenugasan->search(fn ($t) => $t->id === $aktif->id) : false;
    $prevTarget = ($idxAktif !== false && $idxAktif > 0) ? $daftarPenugasan[$idxAktif - 1] : null;
    $nextTarget = ($idxAktif !== false && $idxAktif < $daftarPenugasan->count() - 1) ? $daftarPenugasan[$idxAktif + 1] : null;

    $totalSemua = $daftarPenugasan->count();
    $totalSelesai = count($daftarSelesai);
    $persenSemua = $totalSemua > 0 ? round(($totalSelesai / $totalSemua) * 100) : 0;

    $daftarSoal = $pertanyaan ?? [];
    $tandaSoal = md5(json_encode(array_column($daftarSoal, 'pertanyaan_id')));

    // Kolom 'sumber' menyatakan posisi PENILAI terhadap yang dinilai (dipakai untuk bobot nilai).
    // Untuk tampilan, hubungan dibalik agar menyatakan posisi REKAN terhadap pengguna yang login.
    $hubunganRekan = fn ($sumber) => match (strtolower(trim((string) $sumber))) {
        'atasan' => 'bawahan',
        'bawahan' => 'atasan',
        default => strtolower(trim((string) $sumber)),
    };

    $labelSumber = function ($sumberKey) use ($namaSumber, $hubunganRekan) {
        $sumberKey = $hubunganRekan($sumberKey);

        return $namaSumber[$sumberKey] ?? ucfirst(str_replace('_', ' ', (string) $sumberKey));
    };

$keyKategori = function ($item) use ($hubunganRekan) {
        $sumber = is_object($item) ? ($item->sumber ?? '') : ($item ?? '');
        $raw = $hubunganRekan($sumber);

        return match (true) {
            str_contains($raw, 'atasan') || str_contains($raw, 'pimpinan') => 'atasan',
            str_contains($raw, 'setim') || str_contains($raw, 'satu_divisi') => 'setim',
            str_contains($raw, 'bawahan') => 'bawahan',
            default => 'lintas',
        };
    };

    $inisialAktif = collect(explode(' ', trim((string) ($aktif->nama ?? 'TG'))))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');

    $deskripsiBawaan = [
        1 => 'Sangat Kurang — Perlu pembinaan intensif.',
        2 => 'Kurang — Masih di bawah ekspektasi.',
        3 => 'Cukup — Memenuhi standar kerja.',
        4 => 'Baik — Konsisten melampaui standar.',
        5 => 'Sangat Baik — Menjadi teladan tim.',
    ];
@endphp

<style>
    @keyframes sikapFadeSlideUp {
        0% { opacity: 0; transform: translateY(14px) scale(0.985); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes sikapShimmer {
        0% { transform: translateX(-120%); }
        100% { transform: translateX(220%); }
    }
    @keyframes sikapAvatarGlow {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-2px); }
    }
    @keyframes sikapSoftFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-2.5px); }
    }
    @keyframes sikapStarTwinkle {
        0%, 100% { transform: scale(1) rotate(0deg); }
        50% { transform: scale(1.24) rotate(6deg); }
    }
    @keyframes sikapPulseRing {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.65; }
    }

    .anim-enter {
        opacity: 0;
        animation: sikapFadeSlideUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .anim-delay-1 { animation-delay: 0.05s; }
    .anim-delay-2 { animation-delay: 0.12s; }
    .anim-delay-3 { animation-delay: 0.19s; }
    .anim-delay-4 { animation-delay: 0.26s; }

    .anim-avatar-loop {
        animation: sikapAvatarGlow 3.2s ease-in-out infinite;
    }
    .anim-float-loop {
        animation: sikapSoftFloat 3s ease-in-out infinite;
    }
    .anim-pulse-loop {
        animation: sikapPulseRing 2.4s ease-in-out infinite;
    }

    .progress-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 45%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
        animation: sikapShimmer 2.2s infinite ease-in-out;
    }

    .star-option:has(input:checked) .star-icon {
        animation: sikapStarTwinkle 1.6s ease-in-out infinite;
    }
    .star-option:has(input:checked) .star-icon:nth-child(1) { animation-delay: 0s; }
    .star-option:has(input:checked) .star-icon:nth-child(2) { animation-delay: 0.12s; }
    .star-option:has(input:checked) .star-icon:nth-child(3) { animation-delay: 0.24s; }
    .star-option:has(input:checked) .star-icon:nth-child(4) { animation-delay: 0.36s; }
    .star-option:has(input:checked) .star-icon:nth-child(5) { animation-delay: 0.48s; }

    .popover-panel {
        transition: opacity 0.22s ease, transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        transform-origin: top right;
    }
    .popover-closed {
        opacity: 0;
        transform: translateY(-8px) scale(0.96);
        pointer-events: none;
    }
    .popover-open {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }
    .no-scrollbar::-webkit-scrollbar {
    display: none;
    }
    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<!-- 1. TAMPILAN PERANGKAT SELULER (< lg): Bilah Navigasi Target Melekat -->
<div class="lg:hidden sticky top-2 z-20 rounded-2xl bg-[#102622]/95 backdrop-blur-md border border-white/15 p-3.5 shadow-xl anim-enter">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="size-10 shrink-0 rounded-xl bg-teal-400 text-teal-950 font-extrabold text-sm grid place-items-center anim-avatar-loop">
                {{ $inisialAktif ?: '360' }}
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-teal-300 truncate">
                        {{ $aktif ? $labelSumber($aktif->sumber ?? '') : 'Target Penilaian' }}
                    </span>
                    <span class="text-[10px] text-white/50">· {{ $totalSelesai }}/{{ $totalSemua }} Selesai</span>
                </div>
                <div class="text-sm font-bold text-white truncate">
                    {{ $aktif->nama ?? 'Pilih Rekan Kerja' }}
                </div>
            </div>
        </div>

        <button type="button" onclick="bukaDrawerTarget()"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 active:scale-95 border border-white/15 text-xs font-bold text-teal-200 cursor-pointer transition-all duration-200">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Ganti ({{ $totalSemua }})
        </button>
    </div>
</div>

<!-- 2. TAMPILAN DESKTOP (lg+): Bilah Navigasi Target Horizontal -->
<div class="hidden lg:block relative z-20 rounded-2xl bg-white/5 border border-white/10 p-3.5 anim-enter">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="px-3 py-1.5 rounded-xl bg-teal-400/15 border border-teal-300/25 text-xs font-bold text-teal-200">
                Progres Penilaian: {{ $totalSelesai }}/{{ $totalSemua }} ({{ $persenSemua }}%)
            </div>
            <div class="w-40 h-2.5 rounded-full bg-white/10 overflow-hidden p-0.5">
                <div class="relative h-full rounded-full bg-teal-300 overflow-hidden progress-shimmer transition-all duration-500 ease-out"
                     style="width: {{ max($persenSemua, 4) }}%"></div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($prevTarget)
                <a href="{{ route('penilaian', ['id' => $prevTarget->id]) }}" title="Sebelumnya: {{ $prevTarget->nama }}"
                   class="group px-3 py-2 rounded-xl bg-white/5 hover:bg-white/15 active:scale-95 border border-white/10 text-xs font-semibold text-white/80 transition-all duration-200 inline-flex items-center gap-1">
                    <span class="transition-transform duration-200 group-hover:-translate-x-0.5">←</span> Sebelumnya
                </a>
            @endif

            <button type="button" id="btnToggleDropdownDesktop" onclick="toggleDropdownTargetDesktop()"
                    class="group inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-teal-300 hover:bg-teal-200 active:scale-95 text-teal-950 text-xs font-extrabold shadow-md hover:shadow-teal-400/25 cursor-pointer transition-all duration-200">
                <svg class="size-4 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Pilih Rekan Dinilai ({{ $totalSemua }})
                <svg id="ikonChevronDesktop" class="size-3.5 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg>
            </button>

            @if($nextTarget)
                <a href="{{ route('penilaian', ['id' => $nextTarget->id]) }}" title="Berikutnya: {{ $nextTarget->nama }}"
                   class="group px-3 py-2 rounded-xl bg-white/5 hover:bg-white/15 active:scale-95 border border-white/10 text-xs font-semibold text-white/80 transition-all duration-200 inline-flex items-center gap-1">
                    Berikutnya <span class="transition-transform duration-200 group-hover:translate-x-0.5">→</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Menu Pilihan Rekan Kerja (Desktop) -->
    <div id="popoverTargetDesktop" class="popover-panel popover-closed absolute right-3.5 top-full mt-2 w-[480px] rounded-3xl bg-[#132b26]/95 backdrop-blur-xl border border-white/15 p-4 shadow-2xl">
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-white/10">
            <span class="text-xs font-bold text-white">Pilih Rekan yang Akan Dinilai</span>
            <button type="button" onclick="toggleDropdownTargetDesktop(false)" class="size-6 rounded-lg hover:bg-white/10 text-xs text-white/60 hover:text-white cursor-pointer transition">✕</button>
        </div>

        <div class="mt-2.5 relative">
            <input type="text" id="cariTargetDesktop" oninput="filterTargetList(this.value, 'desktop')"
                   placeholder="Cari nama atau jabatan..."
                   class="w-full px-3.5 py-2 rounded-xl bg-black/30 border border-white/15 text-xs text-white placeholder:text-white/40 focus:outline-none focus:border-teal-300 transition-colors">
        </div>

        <div class="mt-2.5 flex flex-wrap gap-1.5" id="chipFilterDesktop">
            @foreach(['semua' => 'Semua', 'belum' => 'Belum Dinilai', 'atasan' => 'Atasan', 'setim' => 'Setim', 'bawahan' => 'Bawahan', 'lintas' => 'Lintas Divisi'] as $kodeFilter => $labelFilter)
                <button type="button" data-filter="{{ $kodeFilter }}"
                        onclick="setFilterKategori('{{ $kodeFilter }}', 'desktop')"
                        class="filter-chip px-2.5 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer active:scale-95 transition-all duration-150
                               {{ $kodeFilter === 'semua' ? 'bg-teal-300 text-teal-950 border-teal-300 font-bold' : 'bg-white/5 text-white/70 border-white/10 hover:bg-white/10' }}">
                    {{ $labelFilter }}
                </button>
            @endforeach
        </div>

        <div id="listTargetDesktop" class="mt-3 max-h-80 overflow-y-auto no-scrollbar space-y-1.5">
                @foreach($daftarPenugasan as $t)
        @php
            $isAktif = $aktif && $t->id === $aktif->id;
            $isDone = in_array($t->id, $daftarSelesai, true);
            $hubLabel = $labelSumber($t->sumber ?? '');
            $katKey = $keyKategori($t->sumber ?? '');
        @endphp
                <a href="{{ route('penilaian', ['id' => $t->id]) }}"
                   data-nama="{{ strtolower(($t->nama ?? '').' '.($t->jabatan ?? '')) }}"
                   data-kategori="{{ $katKey }}"
                   data-status="{{ $isDone ? 'selesai' : 'belum' }}"
                   class="target-item flex items-center justify-between gap-3 rounded-xl p-2.5 border transition-all duration-200 hover:translate-x-1
                          {{ $isAktif ? 'bg-teal-400/20 border-teal-300' : 'bg-white/5 border-white/10 hover:bg-white/10' }}">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-white truncate">{{ $t->nama ?? 'Karyawan' }}</div>
                        <div class="text-[11px] text-white/60 truncate">{{ $t->jabatan ?? '' }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="px-2 py-0.5 rounded-md bg-white/10 text-[10px] font-semibold text-white/75">{{ $hubLabel }}</span>
                        @if($isDone)
                            <span class="px-2 py-0.5 rounded-md bg-emerald-400/20 text-emerald-300 text-[10px] font-bold">Selesai</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</div>

<!-- 3. AREA FORMULIR PENILAIAN -->
<section class="space-y-4">
    @if($aktif)
        <!-- Identitas Karyawan yang Dinilai -->
        <div class="rounded-3xl bg-white/5 border border-white/10 p-4 lg:p-5 flex flex-wrap items-center justify-between gap-4 anim-enter anim-delay-1 hover:border-white/20 transition-colors duration-300">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="size-12 shrink-0 rounded-2xl bg-teal-300 text-teal-950 font-extrabold text-base grid place-items-center anim-avatar-loop">
                    {{ $inisialAktif ?: '360' }}
                </div>
                <div class="min-w-0">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-teal-400/15 text-teal-200 text-[11px] font-bold anim-float-loop">
                        {{ $labelSumber($aktif->sumber ?? '') }}
                    </span>
                    <h2 class="text-lg lg:text-xl font-bold text-white truncate mt-1">
                        {{ $aktif->nama ?? 'Rekan Kerja' }}
                    </h2>
                    <p class="text-xs text-white/60 truncate">{{ $aktif->jabatan ?? '' }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3 ml-auto">
                <div class="text-right">
                    <div class="text-[11px] text-white/60">Kelengkapan Penilaian</div>
                    <div id="indikatorKelengkapan" class="text-sm font-extrabold text-teal-200 transition-transform duration-200">
                        0/{{ count($daftarSoal) }} Terjawab
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigasi Bagian 1 & Bagian 2 -->
        <div class="grid grid-cols-2 gap-3 anim-enter anim-delay-2">
            <button type="button" id="tabBagian1" onclick="pilihBagian(1)"
                    class="rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/15 border-teal-300 shadow-md">
                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-300">Bagian 1 · Wajib Diisi</div>
                <div class="text-xs lg:text-sm font-bold text-white mt-0.5">Penilaian Kompetensi BARS</div>
            </button>
            <button type="button" id="tabBagian2" onclick="pilihBagian(2)"
                    class="rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/5 border-white/10 hover:bg-white/10">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Bagian 2 · Wajib Diisi</div>
                <div class="text-xs lg:text-sm font-bold text-white/80 mt-0.5">Saran &amp; Apresiasi</div>
            </button>
        </div>

        <!-- FORMULIR UTAMA -->
        <form method="POST" action="{{ Route::has('penilaian.simpan') ? route('penilaian.simpan') : url('/penilaian') }}" id="formPenilaian360" class="space-y-4">
            @csrf
            <input type="hidden" name="penugasan" value="{{ $aktif->id }}">
            <input type="hidden" name="tanda" value="{{ $tandaSoal }}">

            <!-- BAGIAN 1: DAFTAR PERTANYAAN KOMPETENSI -->
            <div id="kontenBagian1" class="space-y-4">
                @forelse($daftarSoal as $no => $q)
                    @php
                        $qObj = (object) $q;
                        $skorLama = old("skor.$no");
                        $catatanLama = old("catatan.$no", '');
                        $wajibCatatanMode = $qObj->wajib ?? 'tidak';
                    @endphp
                    <div class="soal-card rounded-3xl bg-slate-100 text-slate-900 p-4 lg:p-6 shadow-lg space-y-4 anim-enter"
                         style="animation-delay: {{ min(0.22 + ($loop->index * 0.08), 0.7) }}s"
                         data-wajib-catatan="{{ $wajibCatatanMode }}"
                         data-soal-index="{{ $no }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-950 text-teal-200 text-[10px] font-extrabold uppercase tracking-wider">
                                {{ $qObj->kompetensi ?? 'Kompetensi' }}
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold anim-pulse-loop">Wajib Pilih Bintang</span>
                                <span class="text-[11px] font-semibold text-slate-500">Pertanyaan {{ $loop->iteration }} dari {{ count($daftarSoal) }}</span>
                            </div>
                        </div>

                        <h3 class="text-sm lg:text-base font-bold text-slate-900 leading-snug">
                            {{ $qObj->teks ?? $qObj->pertanyaan ?? '' }}
                        </h3>

                        <div>
                            <div class="text-xs font-semibold text-slate-600 mb-3">
                                Pilih Penilaian Bintang (1–5) <span class="text-rose-600 font-bold">*</span>
                            </div>

                            <!-- 5 Kartu Bintang Terpusat dengan Animasi Interaktif & Looping -->
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                                @for($lvl = 1; $lvl <= 5; $lvl++)
                                    @php
                                        $rubrikKey = "rubrik_{$lvl}";
                                        $infoLevel = $level[$lvl] ?? null;
                                        $namaLevel = is_array($infoLevel)
                                            ? ($infoLevel['nama'] ?? '')
                                            : ($infoLevel->nama ?? '');
                                        $deskripsiLevel = is_array($infoLevel)
                                            ? ($infoLevel['deskripsi'] ?? '')
                                            : ($infoLevel->deskripsi ?? '');

                                        $teksRubrik = trim((string) ($qObj->$rubrikKey ?? ''));
                                        if ($teksRubrik === '') {
                                            if ($namaLevel !== '' && $deskripsiLevel !== '') {
                                                $teksRubrik = "{$namaLevel} — {$deskripsiLevel}";
                                            } elseif ($namaLevel !== '') {
                                                $teksRubrik = $namaLevel;
                                            } else {
                                                $teksRubrik = $deskripsiBawaan[$lvl];
                                            }
                                        }
                                    @endphp
                                    <label class="star-option group relative flex flex-col items-center justify-center text-center gap-2 rounded-2xl border-2 border-slate-200 bg-white p-4 lg:p-5 cursor-pointer select-none
                                                  transition-all duration-200 ease-out
                                                  hover:-translate-y-1.5 hover:border-teal-500 hover:shadow-md
                                                  active:scale-95
                                                  has-[:checked]:-translate-y-1.5 has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/90 has-[:checked]:shadow-lg has-[:checked]:ring-2 has-[:checked]:ring-emerald-700/20">
                                        <input type="radio"
                                               name="skor[{{ $no }}]"
                                               value="{{ $lvl }}"
                                               {{ (int) $skorLama === $lvl ? 'checked' : '' }}
                                               onchange="onPilihBintang(this)"
                                               class="sr-only soal-radio"
                                               required>

                                        <!-- Baris Ikon Bintang di Tengah dengan Animasi Skala & Kilau -->
                                        <div class="flex items-center justify-center gap-0.5 text-base lg:text-lg tracking-wider text-amber-400
                                                    transition-transform duration-200 ease-out
                                                    group-hover:scale-110 group-has-[:checked]:text-amber-500"
                                             aria-label="{{ $lvl }} Bintang">
                                            @for($s = 1; $s <= $lvl; $s++)
                                                <span class="star-icon inline-block">★</span>
                                            @endfor
                                        </div>

                                        <!-- Keterangan Tingkat Kepuasan / Rubrik -->
                                        <p class="text-xs leading-relaxed text-slate-600 transition-colors duration-200 group-has-[:checked]:text-slate-900 group-has-[:checked]:font-semibold">
                                            {{ $teksRubrik }}
                                        </p>
                                    </label>
                                @endfor
                            </div>
                            @error("skor.$no")
                                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Kolom Catatan / Komentar per Pertanyaan -->
                        <div class="pt-3 border-t border-slate-200/80">
                            <label for="catatan_{{ $no }}" class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-slate-700 mb-1.5">
                                <span>Catatan / Alasan Penilaian</span>
                                <span id="badgeCatatan_{{ $no }}"
                                      class="px-2 py-0.5 rounded-md text-[11px] font-medium transition-all duration-200
                                             {{ $wajibCatatanMode === 'selalu' ? 'bg-rose-100 text-rose-700 font-bold' : 'bg-slate-200/80 text-slate-600' }}">
                                    {{ $wajibCatatanMode === 'selalu' ? 'Wajib diisi' : ($wajibCatatanMode === 'ekstrem' ? 'Opsional (wajib jika memilih 1 atau 5 bintang)' : 'Opsional') }}
                                </span>
                            </label>
                            <textarea name="catatan[{{ $no }}]" id="catatan_{{ $no }}" rows="2"
                                      {{ $wajibCatatanMode === 'selalu' ? 'required' : '' }}
                                      placeholder="Tuliskan catatan atau contoh perilaku kerja terkait kompetensi ini..."
                                      class="w-full rounded-xl bg-white border {{ $errors->has("catatan.$no") ? 'border-rose-500' : 'border-slate-300' }} px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15 transition-all duration-200">{{ $catatanLama }}</textarea>
                            <p id="galatCatatan_{{ $no }}" class="mt-1 text-xs font-semibold text-rose-600 {{ $errors->has("catatan.$no") ? '' : 'hidden' }}">
                                {{ $errors->first("catatan.$no") ?: 'Catatan wajib diisi untuk skor ekstrem (1 atau 5 bintang).' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-3xl bg-white/5 border border-white/10 p-8 text-center text-sm text-white/70 anim-enter anim-delay-3">
                        Belum ada butir pertanyaan aktif pada periode ini.
                    </div>
                @endforelse

                <div class="flex items-center justify-between gap-3 anim-enter anim-delay-4">
                    <p id="pesanBelumLengkap" class="hidden text-xs font-bold text-amber-300 animate-pulse">
                        Harap lengkapi penilaian bintang dan catatan wajib sebelum melanjutkan.
                    </p>
                    <button type="button" onclick="lanjutKeSaran()"
                            class="group ml-auto inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-teal-300 hover:bg-teal-200 hover:-translate-y-0.5 active:scale-95 text-teal-950 text-xs lg:text-sm font-extrabold shadow-lg hover:shadow-teal-400/25 cursor-pointer transition-all duration-200">
                        Lanjut ke Saran &amp; Apresiasi
                        <svg class="size-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <!-- BAGIAN 2: SARAN & APRESIASI (WAJIB DIISI UNTUK LAPORAN KARYAWAN) -->
            <div id="kontenBagian2" class="hidden space-y-4">
                <div class="rounded-3xl bg-slate-100 text-slate-900 p-5 lg:p-6 shadow-lg space-y-4 anim-enter">
                    <div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-950 text-teal-200 text-[10px] font-extrabold uppercase tracking-wider anim-pulse-loop">Wajib Diisi · Bahan Laporan Karyawan</span>
                        <h3 class="text-base font-bold text-slate-900 mt-2">Saran &amp; Apresiasi untuk {{ $aktif->nama ?? 'Rekan Kerja' }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Masukan Anda akan dirangkum secara anonim ke dalam laporan evaluasi kinerja karyawan yang bersangkutan.</p>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label for="inputSaran" class="font-bold text-slate-800 block mb-1.5">
                                Saran Pengembangan &amp; Apresiasi Kinerja <span class="text-rose-600 font-bold">*</span>
                            </label>
                            <textarea name="saran" id="inputSaran" rows="5" required
                                      placeholder="Tuliskan apresiasi atas hal positif yang sudah baik serta saran konstruktif untuk pengembangan ke depannya..."
                                      class="w-full rounded-2xl bg-white border {{ $errors->has('saran') ? 'border-rose-500' : 'border-slate-300' }} p-3.5 text-slate-900 focus:outline-none focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800/15 transition-all duration-200">{{ old('saran') }}</textarea>
                            @error('saran')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 anim-enter anim-delay-1">
                    <button type="button" onclick="pilihBagian(1)"
                            class="group inline-flex items-center gap-1.5 px-4 py-3 rounded-2xl bg-white/10 hover:bg-white/15 active:scale-95 border border-white/15 text-xs font-bold text-white cursor-pointer transition-all duration-200">
                        <span class="transition-transform duration-200 group-hover:-translate-x-1">←</span> Kembali ke Kompetensi
                    </button>
                    <button type="submit"
                            class="group inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-teal-300 hover:bg-teal-200 hover:-translate-y-0.5 active:scale-95 text-teal-950 text-xs lg:text-sm font-extrabold shadow-lg hover:shadow-teal-400/25 cursor-pointer transition-all duration-200">
                        <svg class="size-4 transition-transform duration-200 group-hover:scale-110" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                        Kirim Penilaian 360°
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="rounded-3xl bg-white/5 border border-white/10 p-10 text-center space-y-2 anim-enter">
            <div class="text-base font-bold text-white">Seluruh Penilaian Telah Selesai</div>
            <p class="text-xs text-white/60">Tidak ada lagi rekan kerja yang perlu dinilai pada periode aktif ini.</p>
        </div>
    @endif
</section>

<!-- 4. PANEL PILIH TARGET PERANGKAT SELULER (< lg) -->
<div id="drawerTargetMobile" class="lg:hidden fixed inset-0 z-50 hidden">
    <div id="backdropDrawerMobile" onclick="tutupDrawerTarget()" class="absolute inset-0 bg-black/70 backdrop-blur-xs opacity-0 transition-opacity duration-200"></div>
    <div id="sheetDrawerMobile" class="absolute inset-x-0 bottom-0 max-h-[85dvh] flex flex-col rounded-t-3xl bg-[#132b26] border-t border-white/15 p-4 shadow-2xl translate-y-full transition-transform duration-300 ease-out">
        <div class="shrink-0">
            <div class="w-10 h-1 rounded-full bg-white/25 mx-auto mb-3"></div>
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10">
                <div>
                    <h3 class="text-sm font-bold text-white">Pilih Rekan yang Dinilai</h3>
                    <p class="text-[11px] text-white/60">{{ $totalSelesai }}/{{ $totalSemua }} Selesai ({{ $persenSemua }}%)</p>
                </div>
                <button type="button" onclick="tutupDrawerTarget()" class="size-8 rounded-xl bg-white/10 active:scale-90 text-white text-xs font-bold cursor-pointer transition">✕</button>
            </div>

            <div class="mt-3">
                <input type="text" id="cariTargetMobile" oninput="filterTargetList(this.value, 'mobile')"
                       placeholder="Cari nama rekan..."
                       class="w-full px-3.5 py-2.5 rounded-xl bg-black/30 border border-white/15 text-xs text-white placeholder:text-white/40 focus:outline-none focus:border-teal-300 transition-colors">
            </div>

            <div class="mt-2.5 flex flex-wrap gap-1.5" id="chipFilterMobile">
                @foreach(['semua' => 'Semua', 'belum' => 'Belum', 'atasan' => 'Atasan', 'setim' => 'Setim', 'bawahan' => 'Bawahan', 'lintas' => 'Lintas Divisi'] as $kodeFilter => $labelFilter)
                    <button type="button" data-filter="{{ $kodeFilter }}"
                            onclick="setFilterKategori('{{ $kodeFilter }}', 'mobile')"
                            class="filter-chip shrink-0 px-3 py-1.5 rounded-lg text-[11px] font-semibold border cursor-pointer active:scale-95 transition-all duration-150
                                   {{ $kodeFilter === 'semua' ? 'bg-teal-300 text-teal-950 border-teal-300 font-bold' : 'bg-white/5 text-white/75 border-white/10' }}">
                        {{ $labelFilter }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="listTargetMobile" class="mt-3 space-y-2 overflow-y-auto no-scrollbar flex-1 min-h-0 pb-4">
            @foreach($daftarPenugasan as $t)
                @php
                    $isAktif = $aktif && $t->id === $aktif->id;
                    $isDone = in_array($t->id, $daftarSelesai, true);
                    $katKey = $keyKategori($t);
                    $hubLabel = $labelSumber($t->sumber ?? '');
                @endphp
                <a href="{{ route('penilaian', ['id' => $t->id]) }}"
                   data-nama="{{ strtolower(($t->nama ?? '').' '.($t->jabatan ?? '')) }}"
                   data-kategori="{{ $katKey }}"
                   data-status="{{ $isDone ? 'selesai' : 'belum' }}"
                   class="target-item flex items-center justify-between gap-3 rounded-2xl p-3.5 border active:scale-[0.98] transition-all duration-150
                          {{ $isAktif ? 'bg-teal-400/20 border-teal-300' : 'bg-white/5 border-white/10' }}">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-white truncate">{{ $t->nama ?? 'Karyawan' }}</div>
                        <div class="text-[11px] text-white/60 truncate">{{ $t->jabatan ?? '' }} · {{ $hubLabel }}</div>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold
                                 {{ $isDone ? 'bg-emerald-400/20 text-emerald-300' : 'bg-white/10 text-white/70' }}">
                        {{ $isDone ? 'Selesai' : 'Nilai' }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const stateFilter = { desktop: 'semua', mobile: 'semua' };

function bukaDrawerTarget() {
    const wrap = document.getElementById('drawerTargetMobile');
    const backdrop = document.getElementById('backdropDrawerMobile');
    const sheet = document.getElementById('sheetDrawerMobile');
    if (!wrap) return;
    wrap.classList.remove('hidden');
    requestAnimationFrame(() => {
        backdrop?.classList.remove('opacity-0');
        sheet?.classList.remove('translate-y-full');
    });
}
function tutupDrawerTarget() {
    const wrap = document.getElementById('drawerTargetMobile');
    const backdrop = document.getElementById('backdropDrawerMobile');
    const sheet = document.getElementById('sheetDrawerMobile');
    if (!wrap) return;
    backdrop?.classList.add('opacity-0');
    sheet?.classList.add('translate-y-full');
    setTimeout(() => wrap.classList.add('hidden'), 260);
}

function toggleDropdownTargetDesktop(forceState) {
    const el = document.getElementById('popoverTargetDesktop');
    const chevron = document.getElementById('ikonChevronDesktop');
    if (!el) return;
    const isClosed = el.classList.contains('popover-closed');
    const buka = typeof forceState === 'boolean' ? forceState : isClosed;

    el.classList.toggle('popover-closed', !buka);
    el.classList.toggle('popover-open', buka);
    chevron?.classList.toggle('rotate-180', buka);

    if (buka) {
        setTimeout(() => document.getElementById('cariTargetDesktop')?.focus(), 80);
    }
}

document.addEventListener('click', (e) => {
    const popover = document.getElementById('popoverTargetDesktop');
    const btn = document.getElementById('btnToggleDropdownDesktop');
    if (popover && popover.classList.contains('popover-open') && !popover.contains(e.target) && !btn?.contains(e.target)) {
        toggleDropdownTargetDesktop(false);
    }
});

function setFilterKategori(kategori, mode) {
    stateFilter[mode] = kategori;
    const wrap = document.getElementById(mode === 'desktop' ? 'chipFilterDesktop' : 'chipFilterMobile');
    wrap?.querySelectorAll('.filter-chip').forEach(btn => {
        const aktif = btn.dataset.filter === kategori;
        btn.className = aktif
            ? 'filter-chip shrink-0 px-3 py-1.5 rounded-lg text-[11px] font-bold border cursor-pointer active:scale-95 transition-all duration-150 bg-teal-300 text-teal-950 border-teal-300'
            : 'filter-chip shrink-0 px-3 py-1.5 rounded-lg text-[11px] font-semibold border cursor-pointer active:scale-95 transition-all duration-150 bg-white/5 text-white/75 border-white/10 hover:bg-white/10';
    });
    const input = document.getElementById(mode === 'desktop' ? 'cariTargetDesktop' : 'cariTargetMobile');
    filterTargetList(input?.value || '', mode);
}

function filterTargetList(keyword, mode) {
    const q = keyword.toLowerCase().trim();
    const kat = stateFilter[mode];
    const list = document.getElementById(mode === 'desktop' ? 'listTargetDesktop' : 'listTargetMobile');
    list?.querySelectorAll('.target-item').forEach(item => {
        const cocokNama = !q || item.dataset.nama.includes(q);
        const cocokKat = kat === 'semua'
            || (kat === 'belum' && item.dataset.status === 'belum')
            || item.dataset.kategori === kat;
        item.style.display = (cocokNama && cocokKat) ? '' : 'none';
    });

    if (!list) return;
    let kosong = list.querySelector('.pesan-kosong');
    if (!kosong) {
        kosong = document.createElement('p');
        kosong.className = 'pesan-kosong py-6 text-center text-xs text-white/50';
        kosong.textContent = 'Tidak ada rekan pada kategori ini.';
        list.appendChild(kosong);
    }
    kosong.hidden = [...list.querySelectorAll('.target-item')].some(item => item.style.display !== 'none');
}

function perbaruiStatusCatatanCard(card) {
    const mode = card.dataset.wajibCatatan;
    const idx = card.dataset.soalIndex;
    const radioTerpilih = card.querySelector('.soal-radio:checked');
    const nilai = radioTerpilih ? parseInt(radioTerpilih.value, 10) : 0;

    const textarea = document.getElementById('catatan_' + idx);
    const badge = document.getElementById('badgeCatatan_' + idx);
    const galat = document.getElementById('galatCatatan_' + idx);

    const wajibSekarang = mode === 'selalu' || (mode === 'ekstrem' && (nilai === 1 || nilai === 5));

    if (textarea) {
        textarea.required = false;
    }
    if (badge) {
        if (wajibSekarang) {
            badge.textContent = mode === 'ekstrem' ? 'Wajib diisi (pilihan 1 atau 5 bintang)' : 'Wajib diisi';
            badge.className = 'px-2 py-0.5 rounded-md text-[11px] font-bold transition-all duration-200 bg-rose-100 text-rose-700 animate-pulse';
        } else {
            badge.textContent = mode === 'ekstrem' ? 'Opsional (wajib jika memilih 1 atau 5 bintang)' : 'Opsional';
            badge.className = 'px-2 py-0.5 rounded-md text-[11px] font-medium transition-all duration-200 bg-slate-200/80 text-slate-600';
        }
    }
    if (!wajibSekarang && galat) {
        galat.classList.add('hidden');
        textarea?.classList.remove('border-rose-500');
    }
}

function validasiBagian1() {
    const cards = document.querySelectorAll('.soal-card');
    for (const card of cards) {
        const radio = card.querySelector('.soal-radio:checked');
        if (!radio) {
            return { valid: false, card, alasan: 'bintang' };
        }
        const idx = card.dataset.soalIndex;
        const textarea = document.getElementById('catatan_' + idx);
        if (textarea && textarea.required && !textarea.value.trim()) {
            return { valid: false, card, textarea, alasan: 'catatan' };
        }
    }
    return { valid: true };
}

function lanjutKeSaran() {
    const hasil = validasiBagian1();
    const peringatan = document.getElementById('pesanBelumLengkap');
    if (!hasil.valid) {
        if (peringatan) {
            peringatan.textContent = hasil.alasan === 'catatan'
                ? 'Harap isi catatan alasan penilaian karena Anda memilih skor 1 atau 5 bintang.'
                : 'Harap pilih tingkat penilaian bintang (1–5) untuk seluruh pertanyaan terlebih dahulu.';
            peringatan.classList.remove('hidden');
        }
        hasil.card.classList.add('ring-2', 'ring-rose-500');
        hasil.card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (hasil.textarea) {
            const idx = hasil.card.dataset.soalIndex;
            document.getElementById('galatCatatan_' + idx)?.classList.remove('hidden');
            hasil.textarea.classList.add('border-rose-500');
            hasil.textarea.focus();
        }
        return;
    }
    peringatan?.classList.add('hidden');
    pilihBagian(2);
}

function pilihBagian(nomor) {
    const b1 = document.getElementById('kontenBagian1');
    const b2 = document.getElementById('kontenBagian2');
    const t1 = document.getElementById('tabBagian1');
    const t2 = document.getElementById('tabBagian2');
    if (!b1 || !b2) return;

    if (nomor === 1) {
        b1.classList.remove('hidden');
        b2.classList.add('hidden');
        t1.className = 'rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/15 border-teal-300 shadow-md';
        t2.className = 'rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/5 border-white/10 hover:bg-white/10';
    } else {
        const hasil = validasiBagian1();
        if (!hasil.valid) {
            lanjutKeSaran();
            return;
        }
        b1.classList.add('hidden');
        b2.classList.remove('hidden');
        t2.className = 'rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/15 border-teal-300 shadow-md';
        t1.className = 'rounded-2xl p-3.5 text-left border transition-all duration-200 active:scale-[0.98] cursor-pointer bg-white/5 border-white/10 hover:bg-white/10';
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

document.getElementById('formPenilaian360')?.addEventListener('submit', (e) => {
    const hasil = validasiBagian1();
    if (!hasil.valid) {
        e.preventDefault();
        pilihBagian(1);
        lanjutKeSaran();
        return;
    }
    const saran = document.getElementById('inputSaran');
    if (saran && !saran.value.trim()) {
        e.preventDefault();
        pilihBagian(2);
        saran.focus();
    }
});

function onPilihBintang(radioEl) {
    const card = radioEl.closest('.soal-card');
    if (card) {
        perbaruiStatusCatatanCard(card);
    }
    hitungKelengkapan(true);
}

function hitungKelengkapan(animasiPop = false) {
    const totalSoal = {{ count($daftarSoal) }};
    const terjawab = document.querySelectorAll('.soal-radio:checked').length;
    const el = document.getElementById('indikatorKelengkapan');
    if (el) {
        el.textContent = `${terjawab}/${totalSoal} Terjawab`;
        if (animasiPop) {
            el.classList.add('scale-110');
            setTimeout(() => el.classList.remove('scale-110'), 200);
        }
    }

    document.querySelectorAll('.soal-card').forEach(card => {
        perbaruiStatusCatatanCard(card);
        if (card.querySelector('.soal-radio:checked')) {
            card.classList.remove('ring-2', 'ring-rose-500');
        }
    });
    if (terjawab >= totalSoal) {
        document.getElementById('pesanBelumLengkap')?.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    hitungKelengkapan(false);
    @if($errors->has('saran'))
        pilihBagian(2);
    @endif
});
</script>
@endpush
