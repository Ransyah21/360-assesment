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
    $orang = $penugasan[$id];
    $akhir = count($pertanyaan) + 1;
    $lama = (int) old('penugasan') === $id;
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
