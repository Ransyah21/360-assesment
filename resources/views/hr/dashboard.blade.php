@extends('hr.layout')
@section('title', 'Dashboard HR')

@section('content')
<div class="px-8 pt-6 pb-10 text-white">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Portal Manajemen HRD — Kinerja 360°</h1>
            <p class="text-xs text-emerald-100/75 mt-1">
                Periode Aktif: <strong>{{ $periodeAktif->nama_periode ?? 'Belum Ada Periode Aktif' }}</strong>
                @if($periodeAktif) ({{ $periodeAktif->tanggal_mulai }} s.d. {{ $periodeAktif->tanggal_selesai }}) @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <form action="{{ route('hr.pengingat') }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 transition">
                    🔔 Kirim Pengingat Massal
                </button>
            </form>

            @if($periodeAktif)
            <form action="{{ route('hr.periode.toggle', $periodeAktif->id) }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 transition">
                    {{ $periodeAktif->status === 'Active' ? '🔒 Kunci Penilaian' : '🔓 Buka Penilaian' }}
                </button>
            </form>
            @endif

            <button onclick="document.getElementById('modalTambahKaryawan').classList.remove('hidden'); document.getElementById('modalTambahKaryawan').classList.add('flex')"
                    class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-400 hover:bg-emerald-300 text-slate-950 transition shadow-lg">
                + Tambah Karyawan
            </button>
        </div>
    </div>

    <!-- 2 KARTU KPI ATAS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-6">
        <div class="glass-card rounded-2xl p-5">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-200/70 font-semibold">Monitoring</p>
                    <p class="text-sm font-medium text-white mt-0.5">Kelengkapan Form Kuesioner</p>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-emerald-500/20 text-emerald-300 text-xs font-bold">{{ $periodeAktif->status ?? 'Draft' }}</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold">{{ $persenTotal }}%</span>
                <span class="text-xs text-emerald-300">Selesai</span>
            </div>
            <div class="w-full bg-black/30 h-2 rounded-full mt-3 overflow-hidden">
                <div class="bg-emerald-400 h-full rounded-full" style="width: {{ $persenTotal }}%"></div>
            </div>
            <p class="text-[11px] text-emerald-100/70 mt-2">{{ $totalSelesaiForm }} / {{ $totalSemuaForm }} Form Kuesioner Terkumpul</p>
        </div>

        <div class="glass-card rounded-2xl p-5">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-200/70 font-semibold">Indeks Agregat SIKAP</p>
                    <p class="text-sm font-medium text-white mt-0.5">Rata-rata Skor Sementara</p>
                </div>
                <span class="px-2.5 py-1 rounded-md bg-white/10 text-emerald-200 text-xs font-semibold">Skala 5.0</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold">{{ number_format($rerataSkor, 2) }}</span>
                <span class="text-xs text-emerald-200/70">/ 5.00</span>
            </div>
            <p class="text-[11px] text-emerald-300 mt-4">✓ Perlindungan privasi threshold minimal 3 penilai aktif</p>
        </div>
    </div>
</div>

<!-- KONTEN PUTIH BAWAH -->
<div class="bg-slate-50 rounded-t-3xl px-8 py-8 space-y-8 min-h-screen">
    <!-- MONITORING 6 DIVISI -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Monitoring Kelengkapan Divisi</h2>
                <p class="text-xs text-slate-500">Data langsung dari penugasan periode aktif per unit kerja.</p>
            </div>
            <a href="{{ route('hr.periode') }}" class="text-xs font-bold text-emerald-700 hover:underline">Kelola Matriks Penilai →</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($monitoringDivisi as $d)
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">{{ $d->nama }}</h3>
                        <p class="text-[11px] text-slate-500">{{ $d->jumlah_karyawan }} Karyawan • {{ $d->total_form }} Form</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $d->persen >= 80 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ $d->persen >= 80 ? 'Optimal' : 'Pantau' }}
                    </span>
                </div>
                <div class="mt-3 flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Kelengkapan</span>
                    <span class="text-slate-800">{{ $d->persen }}%</span>
                </div>
                <div class="w-full bg-slate-200 h-2 rounded-full mt-1.5 overflow-hidden">
                    <div class="h-full rounded-full {{ $d->persen >= 80 ? 'bg-emerald-600' : 'bg-amber-500' }}" style="width: {{ $d->persen }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-2 text-right">{{ $d->selesai_form }}/{{ $d->total_form }} Selesai</p>
            </div>
            @endforeach
        </div>
    </div>

    <!-- TABEL DATA KARYAWAN & BUKA BLOKIR -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Master Data Karyawan & Keamanan Akun</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-700 text-white">{{ $karyawanList->count() }} Akun</span>
            </div>

            <!-- FORM FILTER & SEARCH REAL -->
            <form method="GET" action="{{ route('hr.dashboard') }}" class="flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau jabatan..."
                       class="px-3.5 py-2 text-xs border border-slate-300 rounded-lg w-52 focus:outline-none focus:border-emerald-600">
                <select name="divisi" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                    <option value="">Semua Divisi</option>
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}" {{ $filterDivisi == $div->id ? 'selected' : '' }}>{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-400 font-bold">
                        <th class="py-3 px-3">Karyawan</th>
                        <th class="py-3 px-3">Atasan Langsung</th>
                        <th class="py-3 px-3">Progres Tugas</th>
                        <th class="py-3 px-3 text-right">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($karyawanList as $k)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full {{ $k->is_diblokir ? 'bg-rose-600' : 'bg-emerald-700' }} text-white font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($k->nama_lengkap, 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $k->nama_lengkap }}
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] uppercase">{{ $k->role }}</span>
                                    </p>
                                    <p class="text-[11px] text-slate-500">{{ $k->jabatan }} • <span class="text-emerald-700 font-semibold">{{ $k->nama_divisi }}</span></p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-3">
                            <p class="font-semibold text-slate-800">{{ $k->nama_atasan ?? '— Top Level / Tanpa Atasan —' }}</p>
                            <p class="text-[11px] text-slate-400">{{ $k->jabatan_atasan ?? '' }}</p>
                        </td>
                        <td class="py-3.5 px-3 w-64">
                            @if($k->is_diblokir)
                                <span class="px-2.5 py-1 rounded-md bg-rose-100 text-rose-700 font-bold text-[11px]">
                                    🔒 Terblokir (Salah Login {{ $k->percobaan_login }}x)
                                </span>
                            @else
                                <div class="flex justify-between text-[11px] font-semibold mb-1">
                                    <span class="text-slate-500">{{ $k->selesai_tugas }}/{{ $k->total_tugas }} Tugas</span>
                                    <span class="text-emerald-700">{{ $k->persen }}%</span>
                                </div>
                                <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-600" style="width: {{ $k->persen }}%"></div>
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-right space-x-1.5">
                            @if($k->is_diblokir)
                                <form action="{{ route('hr.karyawan.unblock', $k->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] shadow-sm">
                                        🔓 Buka Blokir
                                    </button>
                                </form>
                            @endif
                            <button onclick="bukaModalEditRelasi({{ $k->id }}, '{{ $k->nama_lengkap }}', {{ $k->id_divisi }}, '{{ $k->id_atasan }}', '{{ $k->role }}')"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                Edit Relasi
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL 1: TAMBAH KARYAWAN BARU -->
<div id="modalTambahKaryawan" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.karyawan.store') }}" method="POST" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        @csrf
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Karyawan Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahKaryawan').classList.add('hidden')" class="text-slate-400 font-bold">✕</button>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="col-span-2">
                <label class="font-bold block mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label class="font-bold block mb-1">Jabatan</label>
                <input type="text" name="jabatan" required class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi</label>
                <select name="id_divisi" class="w-full border rounded-lg p-2 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Username Login</label>
                <input type="text" name="username" required class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label class="font-bold block mb-1">Email</label>
                <input type="email" name="email" required class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label class="font-bold block mb-1">Role Akses</label>
                <select name="role" class="w-full border rounded-lg p-2 bg-white">
                    <option value="karyawan">Karyawan</option>
                    <option value="atasan">Atasan Langsung</option>
                    <option value="hr_admin">HR Admin</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung</label>
                <select name="id_atasan" class="w-full border rounded-lg p-2 bg-white">
                    <option value="">-- Tidak Ada --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}">{{ $at->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahKaryawan').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Simpan Karyawan</button>
        </div>
    </form>
</div>

<!-- MODAL 2: EDIT RELASI ATASAN & DIVISI -->
<div id="modalEditRelasi" class="fixed inset-0 bg-black/60 hidden items-center justify-center p-4 z-50">
    <form id="formEditRelasi" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        @csrf
        @method('PUT')
        <div class="flex justify-between items-center border-b pb-3">
            <h3 id="judulEditRelasi" class="text-base font-bold text-slate-900">Edit Relasi Karyawan</h3>
            <button type="button" onclick="document.getElementById('modalEditRelasi').classList.add('hidden')" class="text-slate-400 font-bold">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Divisi</label>
                <select id="editDivisi" name="id_divisi" class="w-full border rounded-lg p-2 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung</label>
                <select id="editAtasan" name="id_atasan" class="w-full border rounded-lg p-2 bg-white">
                    <option value="">-- Tanpa Atasan --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}">{{ $at->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Peran (Role)</label>
                <select id="editRole" name="role" class="w-full border rounded-lg p-2 bg-white">
                    <option value="karyawan">Karyawan</option>
                    <option value="atasan">Atasan Langsung</option>
                    <option value="hr_admin">HR Admin</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalEditRelasi').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold">Simpan Perubahan</button>
        </div>
    </form>
</div>

<script>
    function bukaModalEditRelasi(id, nama, idDivisi, idAtasan, role) {
        document.getElementById('judulEditRelasi').innerText = 'Edit Relasi: ' + nama;
        document.getElementById('formEditRelasi').action = '/hr/karyawan/' + id + '/relasi';
        document.getElementById('editDivisi').value = idDivisi;
        document.getElementById('editAtasan').value = idAtasan || '';
        document.getElementById('editRole').value = role;
        document.getElementById('modalEditRelasi').classList.remove('hidden');
        document.getElementById('modalEditRelasi').classList.add('flex');
    }
</script>
@endsection
