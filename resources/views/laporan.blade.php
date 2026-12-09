@extends('layouts.app')
@section('title', 'Laporan')
@section('subjudul', 'Hasil penilaian 360° dan rencana pengembangan Anda')

@section('content')
@if (! ($perspektif || $skorAkhir))
<p class="rounded-2xl bg-slate-100 text-slate-900 p-5 text-sm">Belum ada hasil. Data muncul setelah penilaian diisi dan periodenya ditutup HR.</p>
@else
<section class="grid sm:grid-cols-3 gap-3">
    @foreach ([['Skor Akhir 360°', number_format($skorAkhir, 2), 'Dari skala 5,00'], ['Rata-rata Divisi', number_format($rataDivisi, 2), 'Divisi Anda'], ['Selisih', sprintf('%+.2f', $skorAkhir - $rataDivisi), 'Terhadap rata-rata']] as [$label, $nilai, $ket])
        <div class="kartu rounded-2xl bg-white/5 border border-white/10 p-4" style="--i: {{ $loop->index }}">
            <div class="text-xs text-teal-200">{{ $label }}</div><div class="text-3xl font-bold">{{ $nilai }}</div><div class="text-xs text-white/50">{{ $ket }}</div>
        </div>
    @endforeach
</section>
<div class="tanpa-cetak flex justify-end">
    <button type="button" onclick="window.print()" class="w-full sm:w-auto rounded-lg bg-teal-300 text-teal-950 font-semibold text-sm px-4 py-3">Cetak atau Simpan PDF</button>
</div>

<section class="grid xl:grid-cols-2 gap-4 text-slate-900">
    <div class="panel rounded-2xl bg-slate-100 p-4">
        <h2 class="font-bold">Perbandingan Diri Sendiri dan Penilai Lain</h2>
        <div class="relative h-80"><canvas id="radarLaporan"></canvas></div>
    </div>
    <div class="panel rounded-2xl bg-slate-100 p-4 space-y-3">
        <h2 class="font-bold">Skor per Perspektif</h2>
        @foreach ($perspektif as $nama => $nilai)
            <div class="rounded-xl bg-white p-3 text-sm">
                <div class="flex justify-between gap-2 font-semibold"><span>{{ $nama }}</span><span>{{ number_format($nilai, 2) }}</span></div>
                <div class="mt-2 h-2 rounded bg-slate-200"><div class="bar h-full rounded bg-emerald-600" style="width: {{ $nilai / 5 * 100 }}%"></div></div>
            </div>
        @endforeach
        <p class="text-xs text-slate-500">Sumber rekan atau lintas divisi dengan kurang dari 3 penilai digabungkan menjadi “Rekan &amp; Lainnya”.</p>
    </div>
</section>

<section class="grid xl:grid-cols-2 gap-4 text-slate-900">
    <div class="panel rounded-2xl bg-slate-100 p-4 space-y-3">
        <h2 class="font-bold">Rencana Pengembangan Individu (IDP)</h2>
        <p class="text-xs text-slate-500">Disusun melalui sesi umpan balik empat mata bersama atasan dan HR.</p>
        @foreach ($idp as $item)
            <div class="rounded-xl bg-white p-3 text-sm">
                <span class="text-xs font-bold {{ $item['prioritas'] === 'Tinggi' ? 'text-rose-700' : 'text-amber-700' }}">Prioritas {{ $item['prioritas'] }}</span>
                <h3 class="font-bold">{{ $item['judul'] }}</h3><p class="text-slate-600">{{ $item['isi'] }}</p>
            </div>
        @endforeach
    </div>
    <div class="panel rounded-2xl bg-slate-100 p-4 space-y-3">
        <h2 class="font-bold">Komentar Penilai (Anonim)</h2>
        @foreach ($komentar as $isi)
            <blockquote class="rounded-xl bg-white p-3 text-sm italic text-slate-600">“{{ $isi }}”</blockquote>
        @endforeach
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
addEventListener('beforeprint', () => Object.values(window.Chart?.instances ?? {}).forEach(c => c.resize()));
const radar = @json($radar);
if (document.getElementById('radarLaporan')) new Chart(document.getElementById('radarLaporan'), {
    type: 'radar',
    data: { labels: radar.labels.map(l => l.split(' ')), datasets: [
        { label: 'Penilai Lain', data: radar.lain, borderColor: '#14532d', backgroundColor: 'rgba(20,83,45,.2)' },
        { label: 'Diri Sendiri', data: radar.diri, borderColor: '#d97706', borderDash: [5, 4], backgroundColor: 'transparent' },
    ] },
    options: { maintainAspectRatio: false, scales: { r: { min: 0, max: 5 } } }
});
</script>
@endpush