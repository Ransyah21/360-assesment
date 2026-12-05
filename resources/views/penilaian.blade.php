@extends('layouts.app')
@section('title', 'Penilaian 360')
@section('subjudul', 'Identitas penilai dirahasiakan')

@section('content')
@if (session('sukses'))
    <div class="rounded-xl bg-emerald-300 text-emerald-950 text-sm px-4 py-3" role="status">{{ session('sukses') }}</div>
@endif
@if ($errors->any())
    <div class="rounded-xl bg-red-100 text-red-800 text-sm px-4 py-3" role="alert">Lengkapi isian yang kosong.</div>
@endif

@if (! \App\Support\DataSikap::periode()['aktif'])
    <p class="rounded-2xl bg-slate-100 text-slate-900 p-6">Belum ada periode penilaian yang aktif.</p>
@elseif (! $id)
    <p class="panel rounded-2xl bg-slate-100 text-slate-900 p-6">Seluruh penugasan penilaian telah diselesaikan. Terima kasih.</p>
@else
@php
    $orang = $penugasan[$id];
    $akhir = count($kompetensi) + 1;
    $lama = (int) old('penugasan') === $id;
@endphp
<section class="panel">
    <h2 class="text-sm font-semibold mb-2">Pilih Karyawan yang Akan Dinilai</h2>
    <div class="flex gap-2 overflow-x-auto pb-2">
        @foreach ($penugasan as $no => $p)
            @continue(in_array($no, $selesai))
            <a href="{{ route('penilaian', ['id' => $no]) }}" class="shrink-0 max-w-56 rounded-xl border px-4 py-3 {{ $no === $id ? 'border-teal-300 bg-white/15' : 'border-white/10 bg-white/5' }}">
                <div class="truncate text-sm font-semibold">{{ $p['nama'] }}</div>
                <div class="text-xs text-white/60">{{ $namaSumber[$p['sumber']] }}</div>
            </a>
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
        <div class="text-xs text-teal-200">{{ $namaSumber[$orang['sumber']] }}</div>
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
            <span class="block text-xs font-semibold">{{ $kompetensi[$no]['nama'] ?? 'Saran & Apresiasi' }}</span>
        </button>
    @endfor
</nav>

<form id="formNilai" method="POST" action="{{ route('penilaian.store') }}" novalidate class="panel rounded-2xl bg-slate-100 text-slate-900 p-4 lg:p-6">
    @csrf
    <input type="hidden" name="penugasan" value="{{ $id }}">
    @foreach ($kompetensi as $no => $k)
        <div data-panel="{{ $no }}" class="panel space-y-4">
            <div>
                <h2 class="text-xl font-bold">{{ $k['nama'] }}</h2>
                <p class="text-sm text-slate-600">{{ $k['deskripsi'] }}</p>
            </div>
            <fieldset>
                <legend class="text-sm font-bold mb-2">Pilih Tingkat Penilaian (1–5)</legend>
                <div class="grid sm:grid-cols-5 gap-2">
                    @foreach ($level as $n => $label)
                        <label class="cursor-pointer rounded-xl bg-white border-2 border-transparent p-3 has-checked:border-emerald-700 has-checked:bg-emerald-50 has-focus-visible:outline-2">
                            <input type="radio" class="sr-only" name="skor[{{ $no }}]" value="{{ $n }}" @checked($lama && old("skor.$no") == $n)>
                            <span class="block text-sm font-bold">Level {{ $n }}</span>
                            <span class="block text-amber-500 text-xs">{{ str_repeat('★', $n) }}</span>
                            <span class="block text-xs text-slate-500">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="block">
                <span class="text-sm font-bold">Catatan dan Bukti Perilaku Nyata <span class="text-red-600">*</span></span>
                <textarea name="catatan[{{ $no }}]" rows="4" maxlength="2000" placeholder="Tuliskan contoh perilaku yang Anda amati" class="mt-2 w-full rounded-xl bg-white p-3 text-sm">{{ $lama ? old("catatan.$no") : '' }}</textarea>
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
const INTI = @json(array_keys($kompetensi));
const AKHIR = INTI.length + 1;
let aktif = 1;
const skor = n => form.querySelector(`[name="skor[${n}]"]:checked`);
const lengkap = n => Boolean(skor(n) && form.querySelector(`[name="catatan[${n}]"]`).value.trim());

function perbarui() {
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
        if (!lengkap(aktif)) return pesan.textContent = 'Pilih tingkat penilaian dan isi catatan terlebih dahulu.';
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
