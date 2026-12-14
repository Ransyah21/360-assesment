@extends('layouts.app')
@section('title', 'Laporan')
@section('subjudul', 'Hasil penilaian 360° dan rencana pengembangan Anda')

@section('content')
@php
    $periodeSedangAktif = (\App\Support\DataSikap::periode()['aktif'] ?? false) === true;
    $laporanTerbuka = ! $periodeSedangAktif && \App\Support\DataSikap::periodeLaporan() !== null;
@endphp
@if (! $laporanTerbuka)
    @php
        $tahapSekarang = $periodeSedangAktif ? 0 : 2;
        $tahapan = [
            ['Penilaian', 'Pengisian penilaian 360° oleh para penilai'],
            ['Penutupan Periode', 'HR menutup periode dan merekap nilai'],
            ['Publikasi Laporan', 'Tahap 5: Umpan Balik dan IDP'],
        ];
    @endphp
    <section class="rounded-3xl border border-white/10 bg-white/5 px-5 py-10 sm:px-10 sm:py-14 text-center text-white">
        <div class="mx-auto grid size-20 place-items-center rounded-full bg-teal-300/10 ring-1 ring-teal-300/30">
            <svg class="size-9 text-teal-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="10.5" width="16" height="10.5" rx="2.5"/>
                <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3M12 14.5v2.5"/>
            </svg>
        </div>
        <h2 class="mt-5 text-xl sm:text-2xl font-bold">Laporan Anda Belum Tersedia</h2>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-white/60">
            Hasil evaluasi 360° akan ditampilkan di halaman ini setelah seluruh tahapan berikut selesai.
        </p>

        <ol class="mx-auto mt-8 grid max-w-3xl gap-3 text-left sm:grid-cols-3">
            @foreach ($tahapan as $i => [$judul, $ket])
                <li class="rounded-2xl border p-4 {{ $i === $tahapSekarang ? 'border-teal-300/60 bg-teal-300/10' : 'border-white/10 bg-white/5' }}">
                    <span class="grid size-8 place-items-center rounded-full text-sm font-bold {{ $i <= $tahapSekarang ? 'bg-teal-300 text-teal-950' : 'bg-white/10 text-white/50' }}">{{ $i < $tahapSekarang ? '✓' : $i + 1 }}</span>
                    <h3 class="mt-3 text-sm font-bold">{{ $judul }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-white/60">{{ $ket }}</p>
                    <p class="mt-3 text-xs font-semibold {{ $i <= $tahapSekarang ? 'text-teal-200' : 'text-white/40' }}">{{ $i < $tahapSekarang ? 'Selesai' : ($i === $tahapSekarang ? 'Sedang berlangsung' : 'Menunggu') }}</p>
                </li>
            @endforeach
        </ol>
    </section>
@else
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
@endif
@endsection

@push('scripts')
<script>
addEventListener('beforeprint', () => Object.values(window.Chart?.instances ?? {}).forEach(c => c.resize()));
const radar = @json($laporanTerbuka ? ($radar ?? null) : null);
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
