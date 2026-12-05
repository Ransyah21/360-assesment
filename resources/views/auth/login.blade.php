@php
    $periode = \App\Support\DataSikap::periode();
    $logo = file_exists(public_path('images/logo-sikap.png'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - SIKAP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,500;1,700;1,800&display=swap" rel="stylesheet">
    @verbatim
    <style>
        * { box-sizing: border-box; margin: 0; }
        [hidden] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #fff; background: linear-gradient(165deg, #022b2b 0%, #1d4140 45%, #5f6666 100%); -webkit-font-smoothing: antialiased; overflow-x: hidden; }
        .halaman { min-height: 100vh; min-height: 100dvh; display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(420px, 1fr); }
        .kiri { position: relative; overflow: hidden; display: flex; flex-direction: column; }
        .cincin { position: absolute; border: 1px solid rgb(255 255 255 / .07); border-radius: 50%; right: -18vw; bottom: -18vw; width: 46vw; height: 46vw; box-shadow: 0 0 0 5vw rgb(255 255 255 / .025), 0 0 0 11vw rgb(255 255 255 / .015); pointer-events: none; }
        .cahaya { position: absolute; width: 50vmax; height: 50vmax; border-radius: 50%; top: -12vmax; left: 12%; background: radial-gradient(circle, rgb(45 212 191 / .24), transparent 65%); pointer-events: none; }
        .merek { position: relative; align-self: flex-start; display: flex; align-items: center; gap: 14px; padding: 20px 44px 22px clamp(24px, 5vw, 88px); background: rgb(255 255 255 / .18); border-radius: 0 0 36px 0; backdrop-filter: blur(10px); }
        .kotak-logo { width: 46px; height: 46px; border-radius: 14px; background: #00595c; display: grid; place-items: center; font-weight: 800; box-shadow: 0 8px 20px rgb(0 0 0 / .25); }
        .kotak-logo img { width: 34px; height: 34px; }
        .nama-sikap { font-size: 28px; font-weight: 800; letter-spacing: .02em; background: linear-gradient(100deg, #7fe3d6 20%, #fff 40%, #c4c9c9 60%, #7fe3d6 80%) 0 0 / 250% 100%; -webkit-background-clip: text; background-clip: text; color: transparent; }
        .isi { position: relative; margin: auto 0; padding: 32px clamp(24px, 5vw, 88px) 40px; }
        .lencana { display: inline-block; padding: 7px 18px; border-radius: 99px; background: #d3bd8f; color: #263332; font-size: 14px; font-weight: 500; font-style: italic; }
        h1 { margin-top: 20px; font-size: clamp(34px, min(4.4vw, 8vh), 76px); line-height: 1.07; letter-spacing: -.025em; font-weight: 800; font-style: italic; }
        h1 span { display: block; }
        h1 em { background: linear-gradient(90deg, #8df0df, #e4d3aa); -webkit-background-clip: text; background-clip: text; color: transparent; padding-right: .12em; }
        .uraian { margin-top: 22px; max-width: 580px; font-size: clamp(15px, 1.05vw, 18px); line-height: 1.75; color: rgb(255 255 255 / .74); }
        .fitur { margin-top: 28px; max-width: 660px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .fitur div, .periode { border: 1px solid rgb(255 255 255 / .12); background: rgb(255 255 255 / .07); border-radius: 18px; backdrop-filter: blur(8px); }
        .fitur div { padding: 16px 18px; transition: transform .25s, background .25s; }
        .fitur div:hover { transform: translateY(-5px); background: rgb(255 255 255 / .14); }
        .fitur b { display: block; font-size: 26px; color: #8df0df; line-height: 1.2; }
        .fitur small { font-size: 12.5px; color: rgb(255 255 255 / .7); }
        .periode { margin-top: 14px; display: inline-flex; align-items: center; gap: 16px; padding: 14px 22px; }
        .periode b { display: block; font-size: 15px; }
        .periode small { font-size: 12.5px; color: rgb(255 255 255 / .65); }
        .titik { width: 11px; height: 11px; border-radius: 50%; background: #a3e635; }
        .titik.mati { background: #94a3b8; }
        .kanan { margin-top: 76px; border-radius: 96px 0 0 0; background: linear-gradient(180deg, #e6ecea, #c9cfce); color: #10292a; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 48px 32px; box-shadow: -24px 0 60px rgb(0 0 0 / .18); }
        .wadah { width: 100%; max-width: 420px; }
        h2 { font-size: clamp(30px, 2.4vw, 40px); font-weight: 700; letter-spacing: -.02em; text-align: center; color: #06393a; }
        .sub { margin-top: 8px; text-align: center; font-size: 14.5px; color: #53686a; }
        form { margin-top: 32px; }
        .grup { margin-bottom: 18px; }
        label { display: block; margin-bottom: 8px; font-size: 13.5px; font-weight: 700; }
        .bidang { position: relative; }
        .bidang > svg { position: absolute; left: 17px; top: 50%; translate: 0 -50%; width: 20px; height: 20px; color: #5d7274; pointer-events: none; transition: color .2s; }
        .bidang:focus-within > svg { color: #00595c; }
        input { width: 100%; height: 56px; padding: 0 52px 0 50px; font: 500 16px 'Plus Jakarta Sans', system-ui, sans-serif; color: inherit; background: rgb(255 255 255 / .7); border: 1.5px solid #fff; border-radius: 16px; outline: none; transition: border-color .2s, box-shadow .2s, background .2s; }
        input::placeholder { color: #7d8f90; }
        input:focus { background: #fff; border-color: #00696c; box-shadow: 0 0 0 4px rgb(0 105 108 / .16); }
        #lihat { position: absolute; right: 6px; top: 6px; width: 44px; height: 44px; display: grid; place-items: center; border: 0; border-radius: 12px; background: none; color: #5d7274; cursor: pointer; }
        #lihat:hover, #lihat[aria-pressed="true"] { background: #dcebe8; color: #00595c; }
        #lihat svg { width: 21px; height: 21px; }
        .catatan { margin-top: 6px; font-size: 12.5px; color: #92400e; }
        .galat { margin-top: 22px; padding: 13px 16px; border-radius: 14px; background: #fee2e2; color: #991b1b; font-size: 13.5px; font-weight: 500; }
        #tombol { position: relative; overflow: hidden; margin-top: 10px; width: 100%; height: 58px; border: 0; border-radius: 16px; background: linear-gradient(100deg, #00494c, #00716f); color: #fff; font: 700 16.5px 'Plus Jakarta Sans', system-ui, sans-serif; cursor: pointer; box-shadow: 0 12px 24px rgb(0 80 82 / .28); transition: transform .2s, box-shadow .2s; }
        #tombol:hover { transform: translateY(-2px); box-shadow: 0 16px 30px rgb(0 80 82 / .38); }
        #tombol:active { transform: scale(.98); }
        #tombol:disabled { opacity: .65; cursor: wait; }
        #tombol::after { content: ''; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 35%, rgb(255 255 255 / .28) 50%, transparent 65%); translate: -100% 0; }
        #tombol:hover::after { translate: 100% 0; transition: translate .7s; }
        .aman { margin-top: 28px; display: flex; gap: 14px; padding: 18px; border-radius: 18px; background: #f5f4ee; }
        .aman svg { flex: none; width: 22px; height: 22px; color: #6f8658; }
        .aman b { font-size: 14px; }
        .aman p { margin-top: 4px; font-size: 12.5px; line-height: 1.65; color: #556465; }
        .kaki { margin-top: 26px; text-align: center; font-size: 12px; color: #647778; }
        @media (max-width: 960px) {
            .halaman { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr; }
            h1 { font-size: clamp(32px, 8vw, 56px); }
            .isi { padding-top: 28px; padding-bottom: 32px; }
            .kanan { margin-top: 0; border-radius: 40px 40px 0 0; padding: 40px 22px; }
        }
        @media (max-width: 560px) {
            .merek { padding: 14px 26px 16px 20px; }
            .uraian { font-size: 14px; }
            .fitur { gap: 8px; }
            .fitur div { padding: 12px 10px; }
            .fitur b { font-size: 20px; }
            .fitur small { font-size: 11px; }
        }
        @media (max-width: 560px) { .fitur, .uraian { display: none; } }
        @media (min-width: 961px) and (max-height: 760px) {
            .isi { padding-top: 16px; padding-bottom: 20px; }
            .uraian { margin-top: 14px; line-height: 1.6; }
            .fitur { margin-top: 16px; } .fitur div { padding: 10px 16px; }
            .kanan { margin-top: 36px; padding-top: 22px; padding-bottom: 18px; }
            .sub, .kaki { display: none; } form { margin-top: 20px; }
            .grup { margin-bottom: 12px; } input, #tombol { height: 50px; } #lihat { top: 3px; }
            .aman { margin-top: 16px; padding: 13px 16px; }
        }
        @media (prefers-reduced-motion: no-preference) {
            .nama-sikap { animation: kilau 5s linear infinite; }
            .cahaya { animation: gerak 12s ease-in-out infinite alternate; }
            .cincin { animation: napas 8s ease-in-out infinite alternate; }
            .logo { animation: putar .9s cubic-bezier(.3,1.6,.5,1) backwards; }
            .muncul { animation: naik .7s ease backwards; animation-delay: calc(var(--i, 0) * 100ms); }
            .kanan { animation: geser .8s cubic-bezier(.2,.8,.2,1) backwards; }
            .titik { animation: denyut 1.8s ease-out infinite; }
            .galat { animation: goyang .45s ease; }
        }
        @keyframes kilau { to { background-position: -250% 0; } }
        @keyframes gerak { to { transform: translate(-14vmax, 20vmax) scale(1.3); } }
        @keyframes napas { to { transform: scale(1.12); } }
        @keyframes putar { from { opacity: 0; rotate: -180deg; scale: .3; } }
        @keyframes naik { from { opacity: 0; translate: 0 22px; } }
        @keyframes geser { from { opacity: 0; translate: 70px 0; } }
        @keyframes denyut { from { box-shadow: 0 0 0 0 rgb(163 230 53 / .7); } to { box-shadow: 0 0 0 11px rgb(163 230 53 / 0); } }
        @keyframes goyang { 25% { translate: -8px 0; } 50% { translate: 8px 0; } 75% { translate: -4px 0; } }
    </style>
    @endverbatim
</head>
<body>
<div class="halaman">
    <section class="kiri">
        <span class="cahaya" aria-hidden="true"></span>
        <span class="cincin" aria-hidden="true"></span>
        <div class="merek">
            <span class="logo kotak-logo">@if ($logo)<img src="{{ asset('images/logo-sikap.png') }}" alt="">@else S @endif</span>
            <span class="nama-sikap">SIKAP</span>
        </div>
        <div class="isi">
            <span class="muncul lencana">Enterprise Performance Suite</span>
            <h1 class="muncul" style="--i:1"><span>Sistem Informasi</span><span>Kinerja &amp; <em>Apresiasi</em></span><span>Pegawai</span></h1>
            <p class="muncul uraian" style="--i:2">Membangun budaya kerja objektif melalui evaluasi multiarah yang terjamin anonimitasnya, kalibrasi skor terstruktur, dan pemetaan potensi untuk pertumbuhan berkelanjutan.</p>
            <div class="muncul fitur" style="--i:3">
                <div><b>360°</b><small>Evaluasi dari berbagai arah</small></div>
                <div><b>5</b><small>Sumber penilai</small></div>
                <div><b>6</b><small>Kompetensi utama</small></div>
            </div>
            <div class="muncul" style="--i:4">
                <div class="periode">
                    <span class="titik {{ $periode['aktif'] ? '' : 'mati' }}"></span>
                    <span><b>{{ $periode['aktif'] ? 'Periode Aktif '.$periode['nama'] : 'Belum Ada Periode Aktif' }}</b><small>{{ $periode['aktif'] ? $periode['rentang'] : 'Menunggu pembukaan oleh HRD' }}</small></span>
                </div>
            </div>
        </div>
    </section>

    <main class="kanan">
        <div class="wadah">
            <h2 class="muncul" style="--i:2">Masuk ke Portal</h2>
            <p class="muncul sub" style="--i:2">Gunakan akun karyawan yang diberikan oleh HRD</p>
            @error('login')
                <p class="galat" role="alert">{{ $message }}</p>
            @enderror
            <form id="formMasuk" method="POST" action="{{ route('login.proses') }}">
                @csrf
                <div class="muncul grup" style="--i:3">
                    <label for="username">Username / NIK</label>
                    <div class="bidang">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.500 8 6.5"/></svg>
                        <input id="username" name="username" value="{{ old('username') }}" required maxlength="50" autocomplete="username" placeholder="Contoh: EMP-012">
                    </div>
                    @error('username')<p class="catatan">{{ $message }}</p>@enderror
                </div>
                <div class="muncul grup" style="--i:4">
                    <label for="password">Kata Sandi</label>
                    <div class="bidang">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
                        <button type="button" id="lihat" aria-pressed="false" aria-label="Tampilkan kata sandi">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.600 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <p id="kapital" class="catatan" hidden>Caps Lock sedang aktif.</p>
                    @error('password')<p class="catatan">{{ $message }}</p>@enderror
                </div>
                <div class="muncul" style="--i:5"><button id="tombol">Masuk →</button></div>
            </form>
            <div class="muncul aman" style="--i:6">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 12l2 2 4-4"/></svg>
                <div><b>Protokol Keamanan</b><p>Akun akan diblokir otomatis setelah 3 kali salah memasukkan kata sandi sesuai standar keamanan data korporat. Hubungi HRD untuk menangani hal tersebut.</p></div>
            </div>
            <p class="kaki">SIKAP · Sistem Informasi Kinerja &amp; Apresiasi Pegawai</p>
        </div>
    </main>
</div>
@verbatim
<script>
const sandi = document.getElementById('password');
const lihat = document.getElementById('lihat');
const tombol = document.getElementById('tombol');
lihat.onclick = () => {
    const tampil = sandi.type === 'password';
    sandi.type = tampil ? 'text' : 'password';
    lihat.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    lihat.setAttribute('aria-pressed', tampil);
};
sandi.addEventListener('keyup', e => document.getElementById('kapital').hidden = !e.getModifierState?.('CapsLock'));
document.getElementById('formMasuk').addEventListener('submit', () => { tombol.disabled = true; tombol.textContent = 'Memproses...'; });
addEventListener('pageshow', () => { tombol.disabled = false; tombol.textContent = 'Masuk →'; });
</script>
@endverbatim
</body>
</html>
