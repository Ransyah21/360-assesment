@extends('hr.layout')
@section('title', 'Periode Penilaian & Konfigurasi')

@section('content')
<div class="px-8 pt-6 pb-8 text-white">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-bold">• Manajemen Siklus & Kuesioner</p>
            <h1 class="text-2xl font-bold mt-1">Periode Penilaian & Konfigurasi Kuesioner 360°</h1>
            <p class="text-xs text-emerald-100/75 mt-1">Atur jadwal pembukaan periode, generate matriks penilai otomatis, dan atur bobot sumber rater.</p>
        </div>
        <button onclick="document.getElementById('modalBuatPeriode').classList.remove('hidden'); document.getElementById('modalBuatPeriode').classList.add('flex')"
                class="px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-slate-950 shadow-lg shrink-0">
            + Buat Periode Baru
        </button>
    </div>

    <div class="flex gap-3 mt-6">
        <a href="{{ route('hr.periode') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500 text-slate-950">
            📅 Daftar Siklus Periode & Matriks
        </a>
        <a href="{{ route('hr.kuesioner') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/15">
            ⚙ Bank Pertanyaan BARS 1–5
        </a>
    </div>
</div>

<div class="bg-slate-50 rounded-t-3xl px-8 py-8 space-y-8 min-h-screen">
    <!-- TABEL SIKLUS PERIODE -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
        <h2 class="text-base font-bold text-slate-900 mb-4">Daftar Siklus Periode Evaluasi</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-400 font-bold">
                        <th class="py-3 px-3">Nama Periode</th>
                        <th class="py-3 px-3">Rentang Tanggal</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-right">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($daftarPeriode as $p)
                    <tr>
                        <td class="py-4 px-3 font-bold text-slate-900">{{ $p->nama_periode }}</td>
                        <td class="py-4 px-3 text-slate-600">{{ $p->tanggal_mulai }} s.d. {{ $p->tanggal_selesai }}</td>
                        <td class="py-4 px-3">
                            <span class="px-2.5 py-1 rounded-full font-bold text-[11px]
                                {{ $p->status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ $p->status }}
                            </span>
                        </td>
                        <td class="py-4 px-3 text-right space-x-2">
                            <form action="{{ route('hr.periode.generate', $p->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold">
                                    ⚡ Generate Matriks Penilai
                                </button>
                            </form>
                            <form action="{{ route('hr.periode.toggle', $p->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 font-semibold">
                                    {{ $p->status === 'Active' ? 'Tutup Periode' : 'Aktifkan Periode' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- FORM PENGATURAN BOBOT DINAMIS (BR-09) -->
    <form action="{{ route('hr.bobot.update') }}" method="POST" class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
        @csrf
        <div class="flex justify-between items-center mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pengaturan Bobot Penilaian Dinamis (BR-09)</h2>
                <p class="text-xs text-slate-500">Sesuaikan persentase bobot jenis kompetensi & sumber penilai (otomatis dinormalisasi jika tanpa bawahan).</p>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                💾 Simpan Pengaturan Bobot
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                <h3 class="text-sm font-bold text-emerald-800">Bobot Jenis Kompetensi (Total 100%)</h3>
                @foreach(['Core', 'Teknis'] as $jenis)
                <div class="p-3 bg-white rounded-lg border border-slate-200 flex justify-between items-center">
                    <span class="font-semibold">Kompetensi {{ $jenis }}</span>
                    <div>
                        <input type="number" step="0.1" name="bobot[{{ $jenis }}]" value="{{ $bobotList[$jenis]->persentase ?? 50 }}"
                               class="w-20 text-right font-bold border border-slate-300 rounded px-2 py-1"> %
                    </div>
                </div>
                @endforeach
            </div>

            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                <h3 class="text-sm font-bold text-slate-800">Bobot Sumber Penilai / Rater (Total 100%)</h3>
                @foreach(['Atasan', 'Rekan Setim', 'Bawahan', 'Lintas Divisi', 'Self'] as $sumber)
                <div class="p-2.5 bg-white rounded-lg border border-slate-200 flex justify-between items-center">
                    <span class="font-semibold">{{ $sumber }}</span>
                    <div>
                        <input type="number" step="0.1" name="bobot[{{ $sumber }}]" value="{{ $bobotList[$sumber]->persentase ?? 20 }}"
                               class="w-20 text-right font-bold border border-slate-300 rounded px-2 py-1"> %
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </form>
</div>

<!-- MODAL BUAT PERIODE BARU -->
<div id="modalBuatPeriode" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.periode.store') }}" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        @csrf
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">Buat Periode Evaluasi Baru</h3>
            <button type="button" onclick="document.getElementById('modalBuatPeriode').classList.add('hidden')" class="text-slate-400 font-bold">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Nama Periode (Misal: Evaluasi Q1 2027)</label>
                <input type="text" name="nama_periode" required class="w-full border rounded-lg p-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-bold block mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" required class="w-full border rounded-lg p-2">
                </div>
                <div>
                    <label class="font-bold block mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" required class="w-full border rounded-lg p-2">
                </div>
            </div>
            <div>
                <label class="font-bold block mb-1">Status Awal</label>
                <select name="status" class="w-full border rounded-lg p-2 bg-white">
                    <option value="Active">Active (Langsung Buka Penilaian)</option>
                    <option value="Draft">Draft</option>
                    <option value="Scheduled">Scheduled</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalBuatPeriode').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Simpan Periode</button>
        </div>
    </form>
</div>
@endsection