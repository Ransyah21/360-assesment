@extends('layouts.app')
@section('title', 'Dashboard')
@section('subjudul', 'Evaluasi kinerja berbasis perilaku nyata secara objektif dan rahasia')

@section('content')
@php
    $total = count($penugasan);
    $jumlahSelesai = count($selesai);
    $tahap = ['Masuk', 'Periode Aktif', 'Pengisian Penilaian', 'Rekapitulasi HR', 'Umpan Balik dan IDP'];
    $tahapAktif = $jumlahSelesai === $total ? 3 : 2;
    $kpi = [
        ['Total Tugas', $total, 'Karyawan yang perlu dinilai'],
        ['Sudah Dinilai', $jumlahSelesai, "Progres $progres%"],
        ['Belum Dinilai', $total - $jumlahSelesai, 'Menunggu penilaian Anda'],
        ['Periode', \App\Support\DataSikap::periode()['nama'], \App\Support\DataSikap::periode()['rentang']],
    ];
@endphp

@if (! empty($pengingatHr))
    <div class="panel rounded-2xl bg-amber-300 text-amber-950 p-4 flex flex-wrap items-center justify-between gap-3 shadow-lg" role="alert">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-amber-950/10 font-bold">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </span>
            <div>
                <div class="text-sm font-extrabold">Pengingat Penilaian dari HR ({{ $pengingatHr['waktu'] }})</div>
                <p class="text-xs text-amber-950/80 mt-0.5">
                    Anda masih memiliki <strong>{{ $pengingatHr['sisa'] }} formulir penilaian 360°</strong> yang belum diselesaikan sebelum periode berakhir ({{ \App\Support\DataSikap::periode()['rentang'] }}).
                </p>
            </div>
        </div>
        <a href="{{ route('penilaian', ['id' => $pengingatHr['tugas_pertama']]) }}"
           class="rounded-xl bg-amber-950 text-amber-50 text-xs font-semibold px-4 py-2.5 hover:bg-amber-900">
            Kerjakan Sekarang
        </a>
    </div>
@endif

<section class="panel rounded-2xl bg-white/5 border border-white/10 p-4">
    <h2 class="text-lg font-semibold">Selamat datang, {{ $pengguna['nama'] }}</h2>
    <p class="text-xs text-white/60 mb-3">{{ $pengguna['jabatan'] }} · Divisi {{ $pengguna['divisi'] }}</p>
    @php
        $penjelasan = [
            'Anda sudah masuk ke sistem menggunakan akun.',
            'HR telah membuka periode penilaian.',
            'Anda mengisi penilaian untuk setiap karyawan yang ditugaskan.',
            'HR mengumpulkan dan menghitung seluruh nilai.',
            'Hasil dibahas bersama atasan dan HR, lalu disusun rencana pengembangan.',
        ];
    @endphp
    <p class="text-xs text-white/60 mb-2">Ketuk salah satu tahap untuk melihat penjelasannya.</p>
    <ol class="grid sm:grid-cols-5 gap-2 items-start">
        @foreach ($tahap as $i => $nama)
            <li>
                <details name="tahap" class="rounded-xl p-3 text-xs {{ $i === $tahapAktif ? 'bg-teal-300 text-teal-950' : ($i < $tahapAktif ? 'bg-white/15' : 'bg-white/5 text-white/60') }}">
                    <summary class="cursor-pointer list-none font-semibold">{{ $i < $tahapAktif ? '✓' : $i + 1 }}&nbsp; {{ $nama }}</summary>
                    <p class="mt-2">{{ $penjelasan[$i] }}</p>
                </details>
            </li>
        @endforeach
    </ol>
</section>

<section class="grid grid-cols-2 xl:grid-cols-4 gap-3">
    @foreach ($kpi as [$label, $nilai, $ket])
        <div class="kartu rounded-2xl bg-white/5 border border-white/10 p-4" style="--i: {{ $loop->index }}">
            <div class="text-xs text-teal-200">{{ $label }}</div>
            <div class="mt-2 text-2xl lg:text-3xl font-bold">{{ $nilai }}</div>
            <div class="text-xs text-white/50">{{ $ket }}</div>
        </div>
    @endforeach
</section>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-4 lg:p-5">
    <div class="flex flex-wrap justify-between gap-2">
        <h2 class="font-bold">Daftar Penugasan Penilaian</h2>
        <span class="text-xs text-slate-500">Progres {{ $progres }}%</span>
    </div>
    <div class="mt-2 h-2 rounded bg-slate-200"><div class="bar h-full rounded bg-emerald-600" style="width: {{ $progres }}%"></div></div>
    <ul class="mt-3 grid xl:grid-cols-2 gap-2">
        @foreach ($penugasan as $id => $p)
            <li class="flex flex-wrap items-center gap-3 rounded-xl bg-white p-3">
                @if ($p['foto'])
                    <img src="{{ asset('storage/'.$p['foto']) }}" alt="" class="size-10 shrink-0 rounded-xl object-cover">
                @else
                    <span class="size-10 shrink-0 rounded-xl bg-emerald-950 text-white text-xs font-bold grid place-items-center">{{ $p['inisial'] }}</span>
                @endif
                <div class="flex-1 min-w-40">
                    <div class="text-sm font-semibold">{{ $p['nama'] }}</div>
                    <div class="text-xs text-slate-500">{{ $namaSumber[$p['sumber']] }} · {{ $p['jabatan'] }}</div>
                </div>
                @if (in_array($id, $selesai))
                    <span class="rounded-lg bg-emerald-100 text-emerald-800 text-xs font-semibold px-3 py-2">Selesai</span>
                @elseif (\App\Support\DataSikap::periode()['aktif'])
                    <a href="{{ route('penilaian', ['id' => $id]) }}" class="rounded-lg bg-emerald-950 text-white text-xs px-3 py-2">Nilai Sekarang</a>
                @endif
            </li>
        @endforeach
    </ul>
</section>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-4 lg:p-5">
    <h2 class="font-bold">Kompetensi yang Dinilai</h2>
    <div class="mt-3 grid sm:grid-cols-2 xl:grid-cols-3 gap-2">
        @foreach ($kompetensi as $k)
            <div class="kartu rounded-xl bg-white p-3">
                <div class="text-sm font-semibold">{{ $k['nama'] }}</div>
                <p class="text-xs text-slate-500">{{ $k['deskripsi'] }}</p>
            </div>
        @endforeach
    </div>
</section>
@endsection
