<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Evaluasi 360° — {{ $rapor->nama_lengkap }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-slate-900 p-10 max-w-3xl mx-auto">
    <div class="flex justify-between items-center border-b-2 border-emerald-800 pb-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-emerald-900">RAPOR EVALUASI KINERJA 360°</h1>
            <p class="text-xs text-slate-500">SIKAP — Sistem Informasi Kinerja & Apresiasi Pegawai • {{ $rapor->nama_periode }}</p>
        </div>
        <button onclick="window.print()" class="print:hidden px-4 py-2 bg-emerald-700 text-white text-xs font-bold rounded-lg">
            🖨 Cetak / Simpan PDF
        </button>
    </div>

    <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-xl border mb-6">
        <div><span class="text-slate-500">Nama Karyawan:</span> <strong>{{ $rapor->nama_lengkap }}</strong></div>
        <div><span class="text-slate-500">Divisi:</span> <strong>{{ $rapor->nama_divisi }}</strong></div>
        <div><span class="text-slate-500">Jabatan:</span> <strong>{{ $rapor->jabatan }}</strong></div>
        <div><span class="text-slate-500">Status Laporan:</span> <strong>{{ $rapor->status_laporan }}</strong></div>
    </div>

    <div class="grid grid-cols-3 gap-4 text-center mb-6">
        <div class="p-4 border rounded-xl">
            <p class="text-xs text-slate-500">Skor Self Assessment</p>
            <p class="text-2xl font-extrabold mt-1">{{ $rapor->skor_self }}</p>
        </div>
        <div class="p-4 border-2 border-emerald-700 bg-emerald-50 rounded-xl">
            <p class="text-xs text-emerald-800 font-bold">SKOR AKHIR 360°</p>
            <p class="text-3xl font-extrabold text-emerald-900 mt-1">{{ $rapor->total_skor_akhir }}</p>
        </div>
        <div class="p-4 border rounded-xl">
            <p class="text-xs text-slate-500">Rerata Penilai Lain</p>
            <p class="text-2xl font-extrabold mt-1">{{ $rapor->skor_others }}</p>
        </div>
    </div>

    <h2 class="text-sm font-bold mb-2">Rincian Agregasi Penilai (Anonimitas Terlindungi)</h2>
    <table class="w-full text-xs border-collapse border mb-6">
        <thead>
            <tr class="bg-slate-100">
                <th class="border p-2 text-left">Sumber Penilaian</th>
                <th class="border p-2 text-center">Rata-rata Skor</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detailSumber as $d)
            <tr>
                <td class="border p-2">{{ $d->sumber_penilaian }}</td>
                <td class="border p-2 text-center font-bold">{{ $d->rata_rata_skor }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($rapor->catatan_kalibrasi)
    <div class="p-4 bg-slate-50 border rounded-xl text-xs mb-4">
        <p class="font-bold mb-1">Catatan Kalibrasi HR:</p>
        <p>{{ $rapor->catatan_kalibrasi }}</p>
    </div>
    @endif

    @if($idp)
    <div class="p-4 bg-amber-50 border border-amber-300 rounded-xl text-xs">
        <p class="font-bold text-amber-900 mb-1">Rencana Pengembangan Individu (IDP — 6 Pekan):</p>
        <p><strong>Pemicu:</strong> {{ $idp->pemicu }}</p>
        <p><strong>Rencana Aksi:</strong> {{ $idp->rencana_aksi ?? 'Dijadwalkan bersama Atasan Langsung' }}</p>
    </div>
    @endif
</body>
</html>