{{-- Variabel: $pengguna, $posisi (kelas posisi menu) --}}
@php
    $bawaan = file_exists(public_path('images/avatar-default.png')) ? asset('images/avatar-default.png') : null;
    $gambar = $pengguna['foto'] ? asset('storage/'.$pengguna['foto']) : $bawaan;
@endphp
<details class="menu-foto relative shrink-0">
    <summary class="block list-none cursor-pointer rounded-full" title="Ganti foto profil" aria-label="Menu foto profil">
        <span class="block size-11 overflow-hidden rounded-full bg-slate-300 ring-2 ring-teal-300/60">
            @if ($gambar)
                <img src="{{ $gambar }}" alt="Foto profil" class="size-full object-cover">
            @else
                <svg viewBox="0 0 24 24" class="size-full text-white" fill="currentColor" aria-hidden="true"><circle cx="12" cy="9" r="4.5"/><path d="M3 24c0-5 4-8.500 9-8.500s9 3.500 9 8.500z"/></svg>
            @endif
        </span>
    </summary>
    <div class="isi-menu absolute z-30 w-52 rounded-xl bg-white p-2 text-sm text-slate-800 shadow-xl {{ $posisi }}">
        @if (Route::has('profil.foto'))
            <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data">
                @csrf
                <label class="block cursor-pointer rounded-lg px-3 py-2 hover:bg-slate-100">
                    Ganti Foto Profil
                    <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="sr-only"
                        onchange="if (this.files[0]) { if (this.files[0].size > 2097152) { alert('Ukuran foto maksimal 2 MB.'); this.value = ''; } else { this.form.submit(); } }">
                </label>
            </form>
        @endif
        @if ($pengguna['foto'])
            <a href="{{ $gambar }}" target="_blank" class="block rounded-lg px-3 py-2 hover:bg-slate-100">Lihat Foto</a>
            @if (Route::has('profil.foto.hapus'))
                <form method="POST" action="{{ route('profil.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button class="w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-red-50">Hapus Foto</button>
                </form>
            @endif
        @endif
        <p class="px-3 pt-1 text-[11px] text-slate-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
    </div>
</details>
