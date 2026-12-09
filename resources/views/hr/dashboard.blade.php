@extends('hr.layout')
@section('title', 'Dashboard HR')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Portal HR Administrator</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Manajemen Kinerja 360°</h1>
        <p class="text-xs text-white/70 mt-1">
            Periode Aktif: <strong class="text-white">{{ $periodeAktif->nama_periode ?? 'Belum Ada Periode Aktif' }}</strong>
            @if($periodeAktif) ({{ $periodeAktif->tanggal_mulai }} s.d. {{ $periodeAktif->tanggal_selesai }}) @endif
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <form action="{{ route('hr.pengingat') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white cursor-pointer">
                <svg class="size-4 text-amber-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                Kirim Pengingat Massal
            </button>
        </form>

        @if($periodeAktif)
        <form action="{{ route('hr.periode.toggle', $periodeAktif->id) }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 border border-white/15 text-white cursor-pointer">
                @if($periodeAktif->status === 'Active')
                    <svg class="size-4 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Kunci Penilaian
                @else
                    <svg class="size-4 text-teal-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    Buka Penilaian
                @endif
            </button>
        </form>
        @endif

        <button type="button"
                onclick="document.getElementById('modalTambahKaryawan').classList.remove('hidden'); document.getElementById('modalTambahKaryawan').classList.add('flex')"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 text-teal-950 shadow-lg cursor-pointer">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Karyawan
        </button>
    </div>
</div>

<section class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="kartu rounded-2xl bg-white/5 border border-white/10 p-5" style="--i: 0">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-teal-200 font-semibold">Monitoring Pengisian</p>
                <p class="text-sm font-medium text-white mt-0.5">Kelengkapan Form Kuesioner</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-teal-300/15 border border-teal-300/25 text-teal-200 text-xs font-bold">
                {{ $periodeAktif->status ?? 'Draft' }}
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold">{{ $persenTotal }}%</span>
            <span class="text-xs text-teal-200">Selesai</span>
        </div>
        <div class="w-full bg-white/10 h-2 rounded-full mt-3 overflow-hidden">
            <div class="bg-teal-300 h-full rounded-full transition-all" style="width: {{ $persenTotal }}%"></div>
        </div>
        <p class="text-xs text-white/60 mt-2.5">{{ $totalSelesaiForm }} dari {{ $totalSemuaForm }} form kuesioner terkumpul</p>
    </div>

    <div class="kartu rounded-2xl bg-white/5 border border-white/10 p-5" style="--i: 1">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-teal-200 font-semibold">Indeks Agregat SIKAP</p>
                <p class="text-sm font-medium text-white mt-0.5">Rata-rata Skor Sementara</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white/10 text-white/80 text-xs font-semibold">Skala 5.0</span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold">{{ number_format($rerataSkor, 2) }}</span>
            <span class="text-xs text-white/60">/ 5.00</span>
        </div>
        <p class="inline-flex items-center gap-1.5 text-xs text-teal-200 mt-4">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            Perlindungan anonimitas minimal 3 penilai aktif
        </p>
    </div>
</section>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Monitoring Kelengkapan Divisi</h2>
            <p class="text-xs text-slate-500">Data langsung dari penugasan periode aktif per unit kerja.</p>
        </div>
        <a href="{{ route('hr.periode') }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-800 hover:text-emerald-950">
            Kelola Matriks Penilai
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach($monitoringDivisi as $d)
        <div class="kartu rounded-xl bg-white p-4 border border-slate-200/70">
            <div class="flex justify-between items-start gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $d->nama }}</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $d->jumlah_karyawan }} Karyawan · {{ $d->total_form }} Form</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $d->persen >= 80 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $d->persen >= 80 ? 'Optimal' : 'Pantau' }}
                </span>
            </div>
            <div class="mt-3 flex justify-between text-xs font-semibold">
                <span class="text-slate-500">Kelengkapan</span>
                <span class="text-slate-900">{{ $d->persen }}%</span>
            </div>
            <div class="w-full bg-slate-200 h-2 rounded-full mt-1.5 overflow-hidden">
                <div class="h-full rounded-full {{ $d->persen >= 80 ? 'bg-emerald-600' : 'bg-amber-500' }}" style="width: {{ $d->persen }}%"></div>
            </div>
            <p class="text-[11px] text-slate-500 mt-2 text-right">{{ $d->selesai_form }}/{{ $d->total_form }} Selesai</p>
        </div>
        @endforeach
    </div>
</section>

<section class="panel rounded-2xl bg-slate-100 text-slate-900 p-5 lg:p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2.5">
            <h2 class="text-base font-bold text-slate-900">Master Data Karyawan &amp; Keamanan Akun</h2>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-950 text-white">{{ $karyawanList->count() }} Akun</span>
        </div>

        <form method="GET" action="{{ route('hr.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <svg class="size-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau jabatan..."
                       class="pl-8 pr-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl w-52 focus:outline-none focus:border-emerald-700">
            </div>
            <select name="divisi" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-xl bg-white">
                <option value="">Semua Divisi</option>
                @foreach($divisiList as $div)
                    <option value="{{ $div->id }}" {{ $filterDivisi == $div->id ? 'selected' : '' }}>{{ $div->nama_divisi }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 hover:bg-emerald-900 text-white text-xs font-semibold cursor-pointer">Cari</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white border border-slate-200/70">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] uppercase text-slate-500 font-bold">
                    <th class="py-3 px-4">Karyawan</th>
                    <th class="py-3 px-4">Atasan Langsung</th>
                    <th class="py-3 px-4">Progres Tugas</th>
                    <th class="py-3 px-4 text-right">Aksi Manajemen</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @foreach($karyawanList as $k)
                <tr class="hover:bg-slate-50/80">
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="size-9 rounded-xl {{ $k->is_diblokir ? 'bg-rose-600' : 'bg-emerald-950' }} text-white font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($k->nama_lengkap, 0, 2)) }}
                            </div>
                            <div>
                                <p class="font-bold text-slate-900">{{ $k->nama_lengkap }}
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] uppercase">{{ $k->role }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500">{{ $k->jabatan }} · <span class="text-emerald-800 font-semibold">{{ $k->nama_divisi }}</span></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <p class="font-semibold text-slate-800">{{ $k->nama_atasan ?? '— Top Level / Tanpa Atasan —' }}</p>
                        <p class="text-[11px] text-slate-400">{{ $k->jabatan_atasan ?? '' }}</p>
                    </td>
                    <td class="py-3.5 px-4 w-64">
                        @if($k->is_diblokir)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-100 text-rose-700 font-bold text-[11px]">
                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                Terblokir (Salah {{ $k->percobaan_login }}x)
                            </span>
                        @else
                            <div class="flex justify-between text-[11px] font-semibold mb-1">
                                <span class="text-slate-500">{{ $k->selesai_tugas }}/{{ $k->total_tugas }} Tugas · Core {{ $k->soal['Core'] }} · Teknis {{ $k->soal['Teknis'] }} soal</span>
                                <span class="text-emerald-800">{{ $k->persen }}%</span>
                            </div>
                            <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-600" style="width: {{ $k->persen }}%"></div>
                            </div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right space-x-1.5">
                        @if($k->is_diblokir)
                            <form action="{{ route('hr.karyawan.unblock', $k->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] cursor-pointer">
                                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                                    Buka Blokir
                                </button>
                            </form>
                        @endif
                        <button type="button"
                                onclick="bukaModalEditRelasi({{ $k->id }}, '{{ $k->nama_lengkap }}', {{ $k->id_divisi }}, '{{ $k->id_atasan }}', '{{ $k->role }}')"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold cursor-pointer">
                            Edit Relasi
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div id="modalTambahKaryawan" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form action="{{ route('hr.karyawan.store') }}" method="POST" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Karyawan Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahKaryawan').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="col-span-2">
                <label class="font-bold block mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Jabatan</label>
                <input type="text" name="jabatan" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi</label>
                <select name="id_divisi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Username Login</label>
                <input type="text" name="username" placeholder="Contoh: EMP-031" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Email</label>
                <input type="email" name="email" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Role Akses</label>
                <select name="role" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="karyawan">Karyawan</option>
                    <option value="atasan">Atasan Langsung</option>
                    <option value="hr_admin">HR Admin</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung</label>
                <select name="id_atasan" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">-- Tidak Ada --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}">{{ $at->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalTambahKaryawan').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan Karyawan</button>
        </div>
    </form>
</div>

<div id="modalEditRelasi" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form id="formEditRelasi" method="POST" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        @method('PUT')
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 id="judulEditRelasi" class="text-base font-bold text-slate-900">Edit Relasi Karyawan</h3>
            <button type="button" onclick="document.getElementById('modalEditRelasi').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Divisi</label>
                <select id="editDivisi" name="id_divisi" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung</label>
                <select id="editAtasan" name="id_atasan" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">-- Tanpa Atasan --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}">{{ $at->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Peran (Role)</label>
                <select id="editRole" name="role" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="karyawan">Karyawan</option>
                    <option value="atasan">Atasan Langsung</option>
                    <option value="hr_admin">HR Admin</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modalEditRelasi').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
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
