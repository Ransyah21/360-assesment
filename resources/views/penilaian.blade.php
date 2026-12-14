@extends('layouts.app')
@section('title', 'Penilaian 360')
@section('subjudul', 'Identitas penilai dirahasiakan')

@section('content')
@if (session('sukses'))
    <div class="rounded-xl bg-emerald-300 text-emerald-950 text-sm px-4 py-3" role="status">{{ session('sukses') }}</div>
@endif
@if ($errors->any())
    <div class="rounded-xl bg-red-100 text-red-800 text-sm px-4 py-3" role="alert">{{ $errors->first('soal') ?: 'Lengkapi isian yang kosong.' }}</div>
@endif

@if (! \App\Support\DataSikap::periode()['aktif'])
    <p class="rounded-2xl bg-slate-100 text-slate-900 p-6">Belum ada periode penilaian yang aktif.</p>
@elseif (! $id)
    <p class="panel rounded-2xl bg-slate-100 text-slate-900 p-6">Seluruh penugasan penilaian telah diselesaikan. Terima kasih.</p>
@else
@php
<<<<<<< Updated upstream
    $orang = $penugasan[$id];
    $akhir = count($pertanyaan) + 1;
    $lama = (int) old('penugasan') === $id;
=======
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

    $labelSumber = function ($sumberKey) use ($namaSumber) {
        return $namaSumber[$sumberKey] ?? ucfirst(str_replace('_', ' ', (string) $sumberKey));
    };

$keyKategori = function ($item) {
        $sumber = strtolower((string) ($item->sumber ?? ''));
        $jabatan = strtolower(trim((string) ($item->jabatan ?? '')));

        $isStaf = str_starts_with($jabatan, 'staf') || str_starts_with($jabatan, 'staff');
        $isJabatanPimpinan = ! $isStaf && (
            str_contains($jabatan, 'head')
            || str_contains($jabatan, 'direktur')
            || str_contains($jabatan, 'supervisor')
        );

        if (str_contains($sumber, 'atasan') || $isJabatanPimpinan) {
            return 'atasan';
        }

        return match (true) {
            str_contains($sumber, 'setim') || str_contains($sumber, 'satu_divisi') => 'setim',
            str_contains($sumber, 'bawahan') => 'bawahan',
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
>>>>>>> Stashed changes
@endphp
@php
    // Sumber pada data = posisi penilai terhadap yang dinilai.
    // Pada daftar tugas, label ditulis dari sudut pandang penilai.
    $labelTugas = [
        'diri' => 'Diri Sendiri', 'bawahan' => 'Atasan Anda', 'setim' => 'Rekan Satu Divisi',
        'atasan' => 'Bawahan Anda', 'lintas' => 'Rekan Lintas Divisi',
    ];
    $urutan = ['bawahan', 'setim', 'atasan', 'lintas'];
    $kelompok = collect($penugasan)->groupBy('sumber', true);
@endphp
<section class="panel space-y-3">
    <h2 class="text-sm font-semibold">Pilih Karyawan yang Akan Dinilai</h2>
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($urutan as $kunci)
            @continue(! $kelompok->has($kunci))
            @php
                $daftar = $kelompok[$kunci];
                $sudah = $daftar->keys()->intersect($selesai)->count();
            @endphp
            <div class="rounded-2xl border border-white/10 bg-white/5 p-3">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-teal-200">{{ $labelTugas[$kunci] }}</h3>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $sudah === $daftar->count() ? 'bg-emerald-300 text-emerald-950' : 'bg-white/10' }}">{{ $sudah }}/{{ $daftar->count() }}</span>
                </div>
<<<<<<< Updated upstream
                               <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    @foreach ($daftar as $no => $p)
                        @if (in_array($no, $selesai))
                            <div class="flex items-center gap-2 rounded-xl bg-white/5 px-3 py-2 text-xs text-white/50">
                                <span>✓</span><span class="truncate">{{ $p['nama'] }}</span>
                            </div>
                        @else
                            <a href="{{ route('penilaian', ['id' => $no]) }}" class="block rounded-xl border px-3 py-2 {{ $no === $id ? 'border-teal-300 bg-white/20' : 'border-white/10 bg-white/5 hover:bg-white/10' }}">
                                <div class="truncate text-sm font-semibold">{{ $p['nama'] }}</div>
                                <div class="truncate text-[11px] text-white/60">{{ $p['jabatan'] }}</div>
                            </a>
=======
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
            @foreach(['semua' => 'Semua', 'belum' => 'Belum Dinilai', 'atasan' => 'Atasan', 'setim' => 'Setim', 'lintas' => 'Lintas Divisi'] as $kodeFilter => $labelFilter)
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
                    $katKey = $keyKategori($t);
                    $hubLabel = ($katKey === 'atasan' && ! str_contains(strtolower((string) ($t->sumber ?? '')), 'atasan'))
                        ? 'Atasan · '.$labelSumber($t->sumber ?? '')
                        : $labelSumber($t->sumber ?? '');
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
>>>>>>> Stashed changes
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="panel rounded-2xl bg-white/5 border border-white/10 p-4 flex flex-wrap items-center gap-4">
    @if ($orang['foto'])
        <img src="{{ asset('storage/'.$orang['foto']) }}" alt="" class="size-12 rounded-xl object-cover">
    @else
        <span class="size-12 rounded-xl bg-teal-300 text-teal-950 font-bold grid place-items-center">{{ $orang['inisial'] }}</span>
    @endif
    <div class="flex-1 min-w-48">
        <div class="text-xs text-teal-200">{{ $labelTugas[$orang['sumber']] }}</div>
        <div class="text-lg font-semibold">{{ $orang['nama'] }}</div>
        <div class="text-xs text-white/60">{{ $orang['jabatan'] }}</div>
    </div>
    <div class="w-full sm:w-60 text-xs">
        Kelengkapan <b id="teksProgres"></b>
        <div class="mt-1 h-2 rounded bg-white/10"><div id="barProgres" class="h-full w-0 rounded bg-lime-300 transition-all"></div></div>
    </div>
</section>

<nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Bagian penilaian">
    @for ($no = 1; $no <= $akhir; $no++)
        <button type="button" data-tab="{{ $no }}" class="shrink-0 xl:flex-1 xl:shrink text-left rounded-xl bg-white/5 border border-white/10 px-4 py-3">
            <span class="block text-[10px] text-teal-200">BAGIAN {{ $no }} <span data-status="{{ $no }}"></span></span>
            <span class="block text-xs font-semibold">{{ $pertanyaan[$no]['kompetensi'] ?? 'Saran & Apresiasi' }}</span>
        </button>
    @endfor
</nav>

<form id="formNilai" method="POST" action="{{ route('penilaian.store') }}" novalidate class="panel rounded-2xl bg-slate-100 text-slate-900 p-4 lg:p-6">
    @csrf
    <input type="hidden" name="penugasan" value="{{ $id }}">
    <input type="hidden" name="tanda" value="{{ md5(json_encode(array_column($pertanyaan, 'pertanyaan_id'))) }}">
    @foreach ($pertanyaan as $no => $q)
        <div data-panel="{{ $no }}" data-wajib="{{ $q['wajib'] ? 1 : 0 }}" class="panel space-y-4">
            <div>
                <span class="rounded-full bg-emerald-900 px-3 py-1 text-[10px] font-bold text-white">{{ strtoupper($q['kompetensi']) }}</span>
                <h2 class="mt-2 text-xl font-bold">{{ $q['teks'] }}</h2>
            </div>
            <fieldset>
                <legend class="text-sm font-bold mb-2">Pilih Tingkat Penilaian (1–5)</legend>
                <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2">
                    @foreach ($level as $n => $label)
                        <label class="cursor-pointer rounded-xl bg-white border-2 border-transparent p-3 has-checked:border-emerald-700 has-checked:bg-emerald-50 has-focus-visible:outline-2">
                            <input type="radio" class="sr-only" name="skor[{{ $no }}]" value="{{ $n }}" @checked($lama && old("skor.$no") == $n)>
                            <span class="block text-sm font-bold">Level {{ $n }}</span>
                            <span class="block text-amber-500 text-xs">{{ str_repeat('★', $n) }}</span>
                            <span class="block text-xs font-semibold text-slate-600">{{ $label }}</span>
                            @if ($q['rubrik'][$n])
                                <span class="mt-1 block text-xs leading-snug text-slate-500">{{ $q['rubrik'][$n] }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="block">
                <span class="flex flex-wrap justify-between gap-1 text-sm font-bold">
                    <span>Catatan dan Bukti Perilaku Nyata <span data-bintang="{{ $no }}" class="text-red-600" hidden>*</span></span>
                    <span class="text-xs font-normal text-slate-500" data-petunjuk="{{ $no }}">{{ $q['wajib'] ? 'Wajib diisi untuk soal ini' : 'Wajib diisi bila memilih skor 1 atau 5' }}</span>
                </span>
                <textarea name="catatan[{{ $no }}]" rows="4" maxlength="2000" placeholder="Tuliskan contoh perilaku yang Anda amati" class="mt-2 w-full rounded-xl bg-white p-3 text-sm">{{ $lama ? old("catatan.$no") : '' }}</textarea>
                @error("catatan.$no")<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
            </label>
        </div>
    @endforeach
    <div data-panel="{{ $akhir }}" class="panel space-y-3">
        <h2 class="text-xl font-bold">Saran dan Apresiasi</h2>
        <textarea name="saran" rows="6" maxlength="2000" placeholder="Tuliskan saran atau apresiasi (opsional)" class="w-full rounded-xl bg-white p-3 text-sm">{{ $lama ? old('saran') : '' }}</textarea>
    </div>
    <p id="pesan" class="mt-3 text-sm text-red-700" role="alert"></p>
    <div class="mt-4 pt-4 border-t border-slate-300 flex flex-wrap gap-2">
        <button type="button" id="btnPrev" class="rounded-lg bg-white px-4 py-3 text-xs font-semibold disabled:opacity-40">Sebelumnya</button>
        <button type="button" id="btnDraf" class="rounded-lg border border-slate-400 px-4 py-3 text-xs font-semibold">Simpan Draf</button>
        <button type="button" id="btnNext" class="w-full sm:w-auto sm:ml-auto rounded-lg bg-emerald-950 text-white px-5 py-3 text-xs font-semibold"></button>
    </div>
</form>
@endif
@endsection

@push('scripts')
@if (session('terkirim'))
<script>try { localStorage.removeItem('draf-sikap-' + @json(session('terkirim'))); } catch {}</script>
@endif
@if (\App\Support\DataSikap::periode()['aktif'] && $id)
<script>
const form = document.getElementById('formNilai');
const pesan = document.getElementById('pesan');
const KUNCI = 'draf-sikap-' + @json($id);
const INTI = @json(array_keys($pertanyaan));
const AKHIR = INTI.length + 1;
let aktif = 1;
const skor = n => form.querySelector(`[name="skor[${n}]"]:checked`);
const panel = n => form.querySelector(`[data-panel="${n}"]`);
const perluCatatan = n => panel(n).dataset.wajib === '1' || ['1', '5'].includes(skor(n)?.value);
const lengkap = n => Boolean(skor(n)) && (!perluCatatan(n) || Boolean(form.querySelector(`[name="catatan[${n}]"]`).value.trim()));

function perbarui() {
    INTI.forEach(n => document.querySelector(`[data-bintang="${n}"]`).hidden = !perluCatatan(n));
    INTI.forEach(n => document.querySelector(`[data-status="${n}"]`).textContent = lengkap(n) ? '✓' : '');
    const jumlah = INTI.filter(lengkap).length;
    document.getElementById('teksProgres').textContent = `${jumlah}/${INTI.length}`;
    document.getElementById('barProgres').style.width = (jumlah / INTI.length * 100) + '%';
}
function buka(n) {
    aktif = n;
    pesan.textContent = '';
    form.querySelectorAll('[data-panel]').forEach(p => p.hidden = Number(p.dataset.panel) !== n);
    document.querySelectorAll('[data-tab]').forEach(t => {
        const on = Number(t.dataset.tab) === n;
        t.classList.toggle('!border-teal-300', on);
        t.classList.toggle('!bg-white/20', on);
        if (on) t.parentElement.scrollTo({ left: t.offsetLeft - t.parentElement.offsetLeft - 16, behavior: 'smooth' });
    });
    document.getElementById('btnPrev').disabled = n === 1;
    document.getElementById('btnNext').textContent = n === AKHIR ? 'Kirim Penilaian' : 'Lanjut ke Bagian Berikutnya';
}
document.querySelectorAll('[data-tab]').forEach(t => t.onclick = () => buka(Number(t.dataset.tab)));
document.getElementById('btnPrev').onclick = () => buka(aktif - 1);
document.getElementById('btnNext').onclick = () => {
    if (aktif < AKHIR) {
        if (!lengkap(aktif)) return pesan.textContent = (skor(aktif) ? 'Catatan wajib diisi untuk skor ini.' : 'Pilih tingkat penilaian terlebih dahulu.');
        return buka(aktif + 1);
    }
    const kurang = INTI.find(n => !lengkap(n));
    if (kurang) { buka(kurang); return pesan.textContent = 'Lengkapi isian yang kosong.'; }
    form.submit();
};
document.getElementById('btnDraf').onclick = () => {
    try {
        localStorage.setItem(KUNCI, JSON.stringify([...new FormData(form)].filter(([k]) => k !== '_token' && k !== 'penugasan')));
        pesan.textContent = 'Draf tersimpan pada peramban ini.';
    } catch { pesan.textContent = 'Draf gagal disimpan.'; }
};
try {
    if (!@json($errors->any())) {
        JSON.parse(localStorage.getItem(KUNCI) || '[]').forEach(([k, v]) => {
            const el = form.querySelector(`[name="${k}"]`);
            if (!el) return;
            if (el.type === 'radio') form.querySelector(`[name="${k}"][value="${Number(v)}"]`).checked = true;
            else el.value = v;
        });
    }
} catch {}
form.addEventListener('input', perbarui);
form.addEventListener('change', perbarui);
perbarui();
buka(1);
</script>
@endif
@endpush
