@extends('layouts.app')
@section('title', 'Kompetensi')
@section('subjudul', 'Standar perilaku, bobot penilaian, dan pencapaian kompetensi')

@section('content')
@if (! array_sum($skor))
<p class="rounded-2xl bg-slate-100 text-slate-900 p-5 text-sm">Belum ada hasil. Data muncul setelah penilaian diisi dan periodenya ditutup HR.</p>
@else
<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-4 lg:p-5">
    <h2 class="font-bold mb-4">Matriks 6 Kompetensi Utama</h2>
    <div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">
        @foreach ($kompetensi as $i => $k)
            @php
                $selisih = round($skor[$i] - $k['target'], 2);
                $kurang = $selisih < 0;
            @endphp
            <article class="kartu rounded-xl bg-white border-2 p-4 text-sm {{ $kurang ? 'border-amber-300' : 'border-transparent' }}" style="--i: {{ $i }}">
                <div class="flex justify-between gap-2">
                    <h3 class="font-bold">{{ $k['nama'] }}</h3>
                    <span class="h-fit shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold {{ $kurang ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $kurang ? 'Perlu Peningkatan' : 'Memenuhi Target' }}</span>
                </div>
                <p class="text-xs text-slate-500">Bobot {{ $k['bobot'] }}%</p>
                <p class="mt-2 text-xs text-slate-600">{{ $k['deskripsi'] }}</p>
                <div class="flex justify-between mt-4 text-xs"><span>Skor Aktual: <b>{{ number_format($skor[$i], 2) }}</b></span><span class="text-slate-500">Target: {{ number_format($k['target'], 2) }}</span></div>
                <div class="mt-1 h-2 rounded bg-slate-200"><div class="bar h-full rounded {{ $kurang ? 'bg-amber-500' : 'bg-emerald-800' }}" style="width: {{ $skor[$i] / 5 * 100 }}%"></div></div>
                <p class="mt-2 text-xs font-semibold {{ $kurang ? 'text-amber-700' : 'text-emerald-700' }}">{{ sprintf('%+.2f dari target', $selisih) }}</p>
                <details class="mt-3 text-xs">
                    <summary class="cursor-pointer font-semibold py-1">Lihat Rubrik</summary>
                    <ol class="mt-1 space-y-1 text-slate-600">@foreach ($level as $n => $label)<li>Level {{ $n }}: {{ $label }}</li>@endforeach</ol>
                </details>
            </article>
        @endforeach
    </div>
</section>
@endif
@endsection