{{-- Variabel: $pengguna, $posisi (kelas posisi menu) --}}
@php
    $fotoDb = $pengguna['foto'] ?? null;
    if (! $fotoDb && \Illuminate\Support\Facades\Auth::check()) {
        $uname = \Illuminate\Support\Facades\Auth::user()->username ?? '';
        $fotoDb = \Illuminate\Support\Facades\DB::table('karyawan')->where('username', $uname)->value('foto')
            ?? \Illuminate\Support\Facades\DB::table('users')->where('id', \Illuminate\Support\Facades\Auth::id())->value('foto');
    }
    $gambar = $fotoDb ? asset('storage/' . $fotoDb) : null;
@endphp
<details class="menu-foto relative shrink-0">
    <summary class="block list-none cursor-pointer rounded-full transition-transform hover:scale-105" title="Pengaturan akun & foto profil" aria-label="Menu akun">
        <span class="block size-11 overflow-hidden rounded-full bg-slate-300 ring-2 ring-teal-300/60 shadow-sm">
            @if ($gambar)
                <img src="{{ $gambar }}" alt="Foto profil" class="size-full object-cover">
            @else
                <svg viewBox="0 0 24 24" class="size-full text-white" fill="currentColor" aria-hidden="true"><circle cx="12" cy="9" r="4.5"/><path d="M3 24c0-5 4-8.500 9-8.500s9 3.500 9 8.500z"/></svg>
            @endif
        </span>
    </summary>
    <div class="isi-menu absolute z-40 w-48 rounded-2xl bg-white p-1.5 text-xs text-slate-800 shadow-2xl border border-slate-200 {{ $posisi }}">
        @if (Route::has('profil.foto'))
            <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data">
                @csrf
                <label class="block cursor-pointer rounded-xl px-3 py-2 font-semibold hover:bg-slate-100">
                    Ganti Foto Profil
                    <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="sr-only"
                        onchange="if (this.files[0]) { if (this.files[0].size > 2097152) { alert('Ukuran foto maksimal 2 MB.'); this.value = ''; } else { this.form.submit(); } }">
                </label>
            </form>
        @endif
        @if ($gambar)
            <a href="{{ $gambar }}" target="_blank" class="block rounded-xl px-3 py-2 font-semibold hover:bg-slate-100">Lihat Foto</a>
            @if (Route::has('profil.foto.hapus'))
                <form method="POST" action="{{ route('profil.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button class="w-full rounded-xl px-3 py-2 text-left font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus Foto</button>
                </form>
            @endif
        @endif
        @if (Route::has('profil.password'))
            <button type="button" onclick="bukaModalGantiPassword()" class="w-full rounded-xl px-3 py-2 text-left font-semibold text-emerald-900 hover:bg-emerald-50 cursor-pointer border-t border-slate-100 mt-1 pt-2">
                Ganti Password
            </button>
        @endif
        <p class="px-3 pt-1 pb-0.5 text-[10px] text-slate-400">JPG, PNG, WEBP &middot; Maks 2 MB.</p>
    </div>
</details>

@once
<div id="modalGantiPassword" class="fixed inset-0 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4 z-50">
    <form action="{{ route('profil.password') }}" method="POST" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4 text-slate-900">
        @csrf
        <div class="flex justify-between items-center border-b border-slate-200 pb-3">
            <h3 class="text-base font-bold text-slate-900">Ganti Password Akun</h3>
            <button type="button" onclick="tutupModalGantiPassword()" class="size-7 rounded-lg hover:bg-slate-100 text-slate-500 font-bold grid place-items-center cursor-pointer" aria-label="Tutup">&times;</button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label class="font-bold block mb-1">Password Lama <span class="text-rose-600">*</span></label>
                <input type="password" name="password_lama" required autocomplete="current-password" placeholder="Masukkan password saat ini" class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Password Baru (Min. 6 Karakter) <span class="text-rose-600">*</span></label>
                <input type="password" name="password_baru" required minlength="6" autocomplete="new-password" placeholder="Masukkan password baru" class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
            <div>
                <label class="font-bold block mb-1">Konfirmasi Password Baru <span class="text-rose-600">*</span></label>
                <input type="password" name="password_baru_confirmation" required minlength="6" autocomplete="new-password" placeholder="Ulangi password baru" class="w-full border border-slate-300 rounded-xl p-2.5">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="tutupModalGantiPassword()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-950 hover:bg-emerald-900 text-white text-xs font-bold cursor-pointer">Simpan Password</button>
        </div>
    </form>
</div>
<script>
    function bukaModalGantiPassword() {
        document.querySelectorAll('details.menu-foto[open]').forEach(d => d.removeAttribute('open'));
        const m = document.getElementById('modalGantiPassword');
        if (!m) return;
        if (m.parentElement !== document.body) document.body.appendChild(m);
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function tutupModalGantiPassword() {
        const m = document.getElementById('modalGantiPassword');
        if (!m) return;
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endonce