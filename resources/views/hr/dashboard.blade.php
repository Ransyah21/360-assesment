@extends('hr.layout')
@section('title', 'Dashboard HR')

@section('content')
@if ($reset = session('password_sementara'))
    <div class="rounded-2xl bg-amber-300/15 border border-amber-300/40 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs leading-relaxed">
            <p class="font-bold text-amber-200">Kata sandi {{ $reset['nama'] }} ({{ $reset['username'] }}) berhasil direset</p>
            <p class="text-white/80">Sampaikan kata sandi sementara ini kepada karyawan dan minta segera menggantinya. Hanya ditampilkan satu kali.</p>
        </div>
        <div class="flex items-center gap-2">
            <code id="sandiSementara" class="rounded-lg bg-black/30 px-3 py-2 text-base font-bold tracking-wider select-all">{{ $reset['password'] }}</code>
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('sandiSementara').textContent).then(() => this.textContent = 'Tersalin')"
                    class="rounded-lg bg-amber-300 hover:bg-amber-200 text-teal-950 text-xs font-bold px-3 py-2 cursor-pointer">Salin</button>
        </div>
    </div>
@endif
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pt-1">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-300">Portal HR Administrator</span>
        <h1 class="text-2xl font-bold tracking-tight mt-0.5">Manajemen Kinerja 360&deg;</h1>
        <p class="text-xs text-white/70 mt-1">
            {{ $periodeAktif && $periodeAktif->status !== 'Active' ? 'Periode Dikunci' : 'Periode Aktif' }}: <strong class="text-white">{{ $periodeAktif->nama_periode ?? 'Belum Ada Periode Aktif' }}</strong>
            @if($periodeAktif) ({{ $periodeAktif->tanggal_mulai }} s.d. {{ $periodeAktif->tanggal_selesai }}) @endif
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <form action="{{ route('hr.pengingat') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 active:scale-95 transition border border-white/15 text-white cursor-pointer">
                <svg class="size-4 text-amber-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                Kirim Pengingat Email
            </button>
        </form>

        @if($periodeAktif)
        <form action="{{ route('hr.periode.toggle', $periodeAktif->id) }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 active:scale-95 transition border border-white/15 text-white cursor-pointer">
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
                onclick="bukaModalTambahKaryawan()"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-300 hover:bg-teal-200 active:scale-95 transition text-teal-950 shadow-lg cursor-pointer">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Karyawan
        </button>
    </div>
</div>

@php
    $usersByUsername = \Illuminate\Support\Facades\Schema::hasTable('users')
        ? \Illuminate\Support\Facades\DB::table('users')->get()->keyBy('username')
        : collect();
    $jumlahTerblokir = $karyawanList->filter(function ($item) use ($usersByUsername) {
        $u = $usersByUsername[$item->username] ?? null;
        return $item->is_diblokir || ($item->percobaan_login >= 3) || ($u && ($u->diblokir_pada || ($u->percobaan_gagal ?? 0) >= 3));
    })->count();
@endphp

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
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

    <div class="kartu rounded-2xl {{ $jumlahTerblokir > 0 ? 'bg-rose-500/15 border-rose-400/40' : 'bg-white/5 border-white/10' }} border p-5" style="--i: 2">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[11px] uppercase tracking-wider {{ $jumlahTerblokir > 0 ? 'text-rose-300' : 'text-teal-200' }} font-semibold">Keamanan &amp; Akses Akun</p>
                <p class="text-sm font-medium text-white mt-0.5">Status Akun Karyawan</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg {{ $jumlahTerblokir > 0 ? 'bg-rose-500 text-white animate-pulse' : 'bg-emerald-400/20 text-emerald-200' }} text-xs font-bold">
                {{ $jumlahTerblokir > 0 ? $jumlahTerblokir . ' Terblokir' : 'Aman' }}
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-extrabold">{{ $karyawanList->where('status_aktif', '!=', false)->count() }}</span>
            <span class="text-xs text-white/60">Karyawan Aktif</span>
        </div>
        <p class="text-xs text-white/70 mt-4">
            @if($jumlahTerblokir > 0)
                Terdapat akun terkunci karena 3x salah sandi. Klik <strong>Buka Blokir</strong> pada tabel di bawah.
            @else
                Seluruh akun aktif dalam kondisi normal &amp; siap mengakses portal.
            @endif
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
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $d->jumlah_karyawan }} Karyawan &middot; {{ $d->total_form }} Form</p>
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
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-base font-bold text-slate-900">Master Data Karyawan &amp; Keamanan Akun</h2>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-950 text-white">{{ $karyawanList->count() }} Akun</span>
            @if($jumlahTerblokir > 0)
                <button type="button" onclick="filterStatusTabel('blokir')" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-600 text-white cursor-pointer">
                    Lihat {{ $jumlahTerblokir }} Terblokir
                </button>
            @endif
        </div>

        <form method="GET" action="{{ route('hr.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <svg class="size-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, No. ID, atau jabatan..."
                       class="pl-8 pr-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl w-52 focus:outline-none focus:border-emerald-700">
            </div>
            <select name="divisi" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-xl bg-white">
                <option value="">Semua Divisi</option>
                @foreach($divisiList as $div)
                    <option value="{{ $div->id }}" {{ $filterDivisi == $div->id ? 'selected' : '' }}>{{ $div->nama_divisi }}</option>
                @endforeach
            </select>
            <select id="filterStatusClient" onchange="filterStatusTabel(this.value)" class="px-3 py-2 text-xs border border-slate-300 rounded-xl bg-white">
                <option value="semua">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="blokir">Terblokir (3x Salah)</option>
                <option value="nonaktif">Nonaktif / Resign</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 hover:bg-emerald-900 text-white text-xs font-semibold cursor-pointer">Cari</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white border border-slate-200/70">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] uppercase text-slate-500 font-bold">
                    <th class="py-3 px-4 w-28">No. ID</th>
                    <th class="py-3 px-4">Karyawan &amp; Divisi</th>
                    <th class="py-3 px-4">Atasan Langsung</th>
                    <th class="py-3 px-4">Progres &amp; Status Akun</th>
                    <th class="py-3 px-4 text-right">Aksi Manajemen</th>
                </tr>
            </thead>
            <tbody id="tabelKaryawanBody" class="divide-y divide-slate-100 text-xs">
                @foreach($karyawanList as $k)
                @php
                    $userRow = $usersByUsername[$k->username] ?? null;
                    $terblokir = $k->is_diblokir || ($k->percobaan_login >= 3) || ($userRow && ($userRow->diblokir_pada || ($userRow->percobaan_gagal ?? 0) >= 3));
                    $aktif = $k->status_aktif ?? true;
                    $fotoUrl = !empty($k->foto) ? asset('storage/' . $k->foto) : null;
                    $statusFilter = ! $aktif ? 'nonaktif' : ($terblokir ? 'blokir' : 'aktif');
                @endphp
                <tr data-status-row="{{ $statusFilter }}" class="hover:bg-slate-50/80 {{ ! $aktif ? 'opacity-60 bg-slate-50' : '' }}">
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-950 text-teal-200 font-mono text-[11px] font-bold tracking-wide shadow-2xs">
                            {{ $k->username }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            @if($fotoUrl)
                                <a href="{{ $fotoUrl }}" target="_blank" title="Lihat foto {{ $k->nama_lengkap }}"
                                   class="size-10 rounded-full overflow-hidden border border-slate-200 shrink-0 shadow-2xs hover:scale-105 transition-transform">
                                    <img src="{{ $fotoUrl }}" alt="{{ $k->nama_lengkap }}" class="size-full object-cover">
                                </a>
                            @else
                                <div class="size-10 rounded-full bg-emerald-950 text-teal-200 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(mb_substr($k->nama_lengkap, 0, 2)) }}
                                </div>
                            @endif
                            <div>
                                <p class="font-bold text-slate-900">
                                    {{ $k->nama_lengkap }}
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] uppercase">{{ $k->role === 'atasan' ? 'Atasan Divisi' : $k->role }}</span>
                                    @if(! $aktif)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold">RESIGN / NONAKTIF</span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-500">{{ $k->jabatan }} &middot; <span class="text-emerald-800 font-semibold">{{ $k->nama_divisi }}</span> &middot; <span class="text-slate-400">{{ $k->email ?? '-' }}</span></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <p class="font-semibold text-slate-800">{{ $k->nama_atasan ?? 'Top Level / Kepala Divisi' }}</p>
                        <p class="text-[11px] text-slate-400">{{ $k->jabatan_atasan ?? '' }}</p>
                    </td>
                    <td class="py-3.5 px-4 w-64">
                        @if($terblokir)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-100 text-rose-700 font-bold text-[11px]">
                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                Terblokir (Salah Sandi 3x)
                            </span>
                        @elseif(! $aktif)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold text-[11px]">
                                Akun Nonaktif (Histori Aman)
                            </span>
                        @else
                            <div class="flex justify-between text-[11px] font-semibold mb-1">
                                <span class="text-slate-500">{{ $k->selesai_tugas }}/{{ $k->total_tugas }} Tugas &middot; Core {{ $k->soal['Core'] }} &middot; Teknis {{ $k->soal['Teknis'] }}</span>
                                <span class="text-emerald-800">{{ $k->persen }}%</span>
                            </div>
                            <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-600" style="width: {{ $k->persen }}%"></div>
                            </div>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                        @if($terblokir)
                            <form action="{{ route('hr.karyawan.unblock', $k->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] shadow-xs cursor-pointer">
                                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                                    Buka Blokir
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('hr.karyawan.reset-password', $k->id) }}" method="POST" class="inline"
                              data-nama="{{ $k->nama_lengkap }}"
                              onsubmit="return confirm('Reset kata sandi ' + this.dataset.nama + '? Kata sandi lama tidak dapat digunakan lagi.')">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-sky-300 text-sky-800 hover:bg-sky-50 text-[11px] font-semibold cursor-pointer">
                                Reset Sandi
                            </button>
                        </form>

                        <button type="button"
                                onclick="bukaModalEditRelasi({{ $k->id }}, '{{ addslashes($k->nama_lengkap) }}', {{ $k->id_divisi }}, '{{ $k->id_atasan }}', '{{ $k->role }}')"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold cursor-pointer">
                            Edit Relasi
                        </button>

                        @if(Route::has('hr.karyawan.toggle-aktif'))
                            <form action="{{ route('hr.karyawan.toggle-aktif', $k->id) }}" method="POST" class="inline"
                                  onsubmit="return confirm('{{ $aktif ? 'Nonaktifkan karyawan ini (Resign / Keluar)? Histori penilaian lama tetap tersimpan aman.' : 'Aktifkan kembali akun karyawan ini?' }}')">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border {{ $aktif ? 'border-amber-300 text-amber-800 hover:bg-amber-50' : 'border-emerald-300 text-emerald-800 hover:bg-emerald-50' }} text-[11px] font-semibold cursor-pointer">
                                    {{ $aktif ? 'Resign' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif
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
            <button type="button" onclick="document.getElementById('modalTambahKaryawan').classList.add('hidden')" class="size-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 font-bold text-base grid place-items-center cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="col-span-2">
                <label class="font-bold block mb-1">Nama Lengkap <span class="text-rose-600">*</span></label>
                <input type="text" name="nama_lengkap" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Divisi <span class="text-rose-600">*</span></label>
                <select id="tambahDivisi" name="id_divisi" onchange="sinkronJabatanDanAtasanTambah()" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}" data-nama-divisi="{{ $div->nama_divisi }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Jabatan <span class="text-rose-600">*</span></label>
                <select id="tambahJabatan" name="jabatan" required class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">-- Pilih Jabatan --</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">No. ID / Username Login <span class="text-rose-600">*</span></label>
                <input type="text" name="username" placeholder="Contoh: EMP-031" required class="w-full border border-slate-300 rounded-xl p-2.5 uppercase">
            </div>
            <div>
                <label class="font-bold block mb-1">Email (Untuk Notifikasi) <span class="text-rose-600">*</span></label>
                <input type="email" name="email" placeholder="nama@perusahaan.com" required class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Role Akses Sistem</label>
                <select id="tambahRole" name="role" onchange="sinkronJabatanDanAtasanTambah()" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="karyawan">Karyawan (Staf / Anggota Divisi)</option>
                    <option value="atasan">Atasan Divisi (Head of Division)</option>
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung (Divisi Terpilih)</label>
                <select id="tambahAtasan" name="id_atasan" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">-- Tanpa Atasan (Top Level) --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}" data-divisi="{{ $at->id_divisi }}">{{ $at->nama_lengkap }} ({{ $at->jabatan }})</option>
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
            <button type="button" onclick="document.getElementById('modalEditRelasi').classList.add('hidden')" class="size-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 font-bold text-base grid place-items-center cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Divisi</label>
                <select id="editDivisi" name="id_divisi" onchange="filterAtasanEdit()" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    @foreach($divisiList as $div)
                        <option value="{{ $div->id }}">{{ $div->nama_divisi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Atasan Langsung (Atasan Divisi)</label>
                <select id="editAtasan" name="id_atasan" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="">-- Tanpa Atasan (Head Divisi) --</option>
                    @foreach($semuaAtasan as $at)
                        <option value="{{ $at->id }}" data-divisi="{{ $at->id_divisi }}">{{ $at->nama_lengkap }} ({{ $at->jabatan }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="font-bold block mb-1">Peran (Role)</label>
                <select id="editRole" name="role" class="w-full border border-slate-300 rounded-xl p-2.5 bg-white">
                    <option value="karyawan">Karyawan</option>
                    <option value="atasan">Atasan Divisi</option>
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
    function filterStatusTabel(status) {
        const select = document.getElementById('filterStatusClient');
        if (select) select.value = status;
        document.querySelectorAll('#tabelKaryawanBody tr').forEach(tr => {
            tr.style.display = (status === 'semua' || tr.dataset.statusRow === status) ? '' : 'none';
        });
    }

    function sinkronJabatanDanAtasanTambah() {
        const divSelect = document.getElementById('tambahDivisi');
        const divId = divSelect.value;
        const namaDiv = divSelect.options[divSelect.selectedIndex]?.dataset.namaDivisi || 'Divisi';
        const role = document.getElementById('tambahRole').value;

        const jabSelect = document.getElementById('tambahJabatan');
        const opsiJabatan = role === 'atasan'
            ? [`Head of ${namaDiv}`]
            : [`Staf ${namaDiv}`, `Senior ${namaDiv}`, `Intern ${namaDiv}`];
        jabSelect.innerHTML = opsiJabatan.map(j => `<option value="${j}">${j}</option>`).join('');

        const atasanSelect = document.getElementById('tambahAtasan');
        let firstMatch = '';
        Array.from(atasanSelect.options).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                return;
            }
            const cocok = opt.dataset.divisi === divId && role !== 'atasan';
            opt.hidden = !cocok;
            if (cocok && !firstMatch) firstMatch = opt.value;
        });
        atasanSelect.value = role === 'atasan' ? '' : firstMatch;
    }

    function bukaModalTambahKaryawan() {
        sinkronJabatanDanAtasanTambah();
        const modal = document.getElementById('modalTambahKaryawan');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function filterAtasanEdit() {
        const divId = document.getElementById('editDivisi').value;
        const atasanSelect = document.getElementById('editAtasan');
        Array.from(atasanSelect.options).forEach(opt => {
            if (!opt.value) return;
            opt.hidden = opt.dataset.divisi !== divId;
        });
    }

    function bukaModalEditRelasi(id, nama, idDivisi, idAtasan, role) {
        document.getElementById('judulEditRelasi').innerText = 'Edit Relasi: ' + nama;
        document.getElementById('formEditRelasi').action = '/hr/karyawan/' + id + '/relasi';
        document.getElementById('editDivisi').value = idDivisi;
        filterAtasanEdit();
        document.getElementById('editAtasan').value = idAtasan || '';
        document.getElementById('editRole').value = role;
        const modal = document.getElementById('modalEditRelasi');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
</script>
@endsection
