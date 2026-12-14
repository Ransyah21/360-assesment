@php
    $pengguna = \App\Support\DataSikap::pengguna();
    $logo = file_exists(public_path('images/logo-sikap.png'));
    $menuHr = [
        ['hr.dashboard', 'Dashboard HR', 'Dashboard', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z', request()->routeIs('hr.dashboard')],
        ['hr.periode', 'Periode & Kuesioner', 'Periode', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z', request()->routeIs('hr.periode') || request()->routeIs('hr.kuesioner')],
        ['hr.laporan', 'Rekap Laporan 360', 'Laporan', 'M6 3h9l4 4v14H6zM9 17v-3M12 17v-6M15 17v-4', request()->routeIs('hr.laporan')],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Dashboard HR') - SIKAP</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        if (localStorage.getItem('sikap_sidebar_collapsed') === '1') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    @verbatim
<style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: radial-gradient(at 70% 0%, #2f5d54, #16302b 55%, #122622) fixed; }
        .bg-white, .bg-slate-50, .bg-slate-100 { color: #0f172a; }
        [hidden] { display: none !important; }
        #sisi { transition: width .28s cubic-bezier(.4,0,.2,1), padding .28s cubic-bezier(.4,0,.2,1); }
        html.sidebar-collapsed #sisi { width: 5.25rem; padding-left: .875rem; padding-right: .875rem; }
        html.sidebar-collapsed #sisi .sidebar-label,
        html.sidebar-collapsed #sisi .sidebar-tagline,
        html.sidebar-collapsed #sisi .sidebar-user-info { display: none; }
        html.sidebar-collapsed #sisi .sidebar-brand-link { justify-content: center; }
        html.sidebar-collapsed #sisi nav a { justify-content: center; padding-left: 0; padding-right: 0; }
        html.sidebar-collapsed #sisi .sidebar-user-row { justify-content: center; }
        html.sidebar-collapsed #sisi .sidebar-logout-btn { padding-left: 0; padding-right: 0; }
        html.sidebar-collapsed #sisi #toggleSidebarIcon { transform: rotate(180deg); }

        /* Sidebar kecil: menu foto profil muncul di samping kanan, tidak terpotong */
        html.sidebar-collapsed #sisi { z-index: 30; }
        html.sidebar-collapsed #sisi > div { overflow: visible; }
        html.sidebar-collapsed #sisi .menu-foto > summary ~ * { left: calc(100% + 1.75rem); right: auto; top: auto; bottom: 0; margin: 0; }

        @view-transition { navigation: auto; }
        #sisi { view-transition-name: sisi; }
        #bawah { view-transition-name: bawah; }
        ::view-transition-old(root) { animation: pudar .15s ease forwards; }
        ::view-transition-new(root) { animation: naik .35s ease; }

        .kartu, .panel { animation: naik .5s cubic-bezier(.2,.8,.2,1) backwards; animation-delay: calc(var(--i, 0) * 70ms); }
        .kartu { transition: transform .22s, box-shadow .22s; }
        a, button { transition: background-color .2s, transform .15s, opacity .2s; }
        button:active, a:active { transform: scale(.97); }

        .nama-sikap { background: linear-gradient(100deg, #7fe3d6 20%, #fff 40%, #d3bd8f 60%, #7fe3d6 80%) 0 0 / 250% 100%; -webkit-background-clip: text; background-clip: text; color: transparent; animation: kilau 4.5s linear infinite; }
        .logo { animation: putar .9s cubic-bezier(.3,1.6,.5,1) backwards, melayang 3.2s 1s ease-in-out infinite; filter: drop-shadow(0 4px 12px rgb(45 212 191 / .35)); transition: transform .3s; }
        a:hover .logo { transform: scale(1.1) rotate(6deg); }

        .cahaya { position: fixed; inset: 0; z-index: -1; overflow: hidden; pointer-events: none; }
        .cahaya i { position: absolute; width: 45vmax; height: 45vmax; border-radius: 50%; background: radial-gradient(circle, rgb(45 212 191 / .24), transparent 65%); top: -15vmax; right: -10vmax; animation: gerak 14s ease-in-out infinite alternate; }
        .cahaya i + i { top: auto; right: auto; bottom: -20vmax; left: -10vmax; background: radial-gradient(circle, rgb(163 230 53 / .14), transparent 65%); animation: gerak 18s ease-in-out infinite alternate-reverse; }

        #sisi nav a { animation: geser .5s ease backwards; }
        #sisi nav a:nth-child(2) { animation-delay: .07s; }
        #sisi nav a:nth-child(3) { animation-delay: .14s; }
        #sisi nav a:hover svg, #bawah a:active svg { animation: goyang .5s ease; }
        details[open] .isi-menu { animation: naik .25s ease; }

        @keyframes kilau { to { background-position: -250% 0; } }
        @keyframes putar { from { opacity: 0; transform: rotate(-180deg) scale(.3); } }
        @keyframes melayang { 50% { transform: translateY(-4px); } }
        @keyframes gerak { to { transform: translate(-12vmax, 10vmax) scale(1.25); } }
        @keyframes geser { from { opacity: 0; transform: translateX(-20px); } }
        @keyframes goyang { 30% { transform: rotate(-14deg); } 65% { transform: rotate(10deg); } }
        @media (hover: hover) { .kartu:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgb(0 0 0 / .2); } }
        @keyframes naik { from { opacity: 0; transform: translateY(14px); } }
        @keyframes pudar { to { opacity: 0; } }
    </style>
        @endverbatim
</head>
<body class="min-h-dvh text-white antialiased">
<div class="cahaya" aria-hidden="true"><i></i><i></i></div>

<div class="mx-auto max-w-[1600px] flex gap-5 p-4 pb-24 lg:p-5">
    <!-- SIDEBAR KIRI (Collapsible dengan tombol melayang di tengah tepi kanan) -->
    <aside id="sisi" class="group/sidebar relative hidden lg:flex flex-col w-64 shrink-0 sticky top-5 h-[calc(100dvh-2.5rem)] rounded-3xl bg-white/5 border border-white/10 p-5">
        <!-- Tombol Toggle di Tengah Tepi Kanan (Tanpa Border, Animasi Halus) -->
        <button type="button" id="toggleSidebarBtn" title="Kecilkan / Perbesar Sidebar"
                class="absolute top-1/2 -translate-y-1/2 -right-3.5 z-20 size-7 rounded-full bg-[#1b3a34]/90 hover:bg-teal-400 text-teal-200 hover:text-teal-950 shadow-md grid place-items-center opacity-50 group-hover/sidebar:opacity-100 hover:scale-110 transition-all duration-200 cursor-pointer">
            <svg id="toggleSidebarIcon" class="size-3.5 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        </button>

        <div class="flex flex-col flex-1 min-h-0 overflow-y-auto overflow-x-hidden">
            <a href="{{ route('hr.dashboard') }}" class="block pb-5 border-b border-white/10" title="SIKAP">
                <span class="sidebar-brand-link flex items-center gap-3">
                    @if ($logo)
                        <img src="{{ asset('images/logo-sikap.png') }}" alt="SIKAP" class="logo size-12 shrink-0 object-contain">
                    @else
                        <span class="size-12 shrink-0 rounded-2xl bg-teal-700 grid place-items-center text-2xl font-black">S</span>
                    @endif
                    <span class="sidebar-label nama-sikap text-3xl font-extrabold tracking-wide">SIKAP</span>
                </span>
                <span class="sidebar-tagline mt-3 block text-xs leading-relaxed text-white/70">Sistem Informasi Kinerja &amp; Apresiasi Pegawai</span>
            </a>

            <nav class="mt-5 space-y-2" aria-label="Menu HR">
                @foreach ($menuHr as [$rute, $label, $pendek, $ikon, $aktif])
                    <a href="{{ route($rute) }}" title="{{ $label }}" class="flex items-center gap-3 rounded-xl px-4 py-3.5 border {{ $aktif ? 'bg-white/15 border-white/20 font-semibold' : 'border-transparent text-white/70 hover:bg-white/10' }}">
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
                        <span class="sidebar-label whitespace-nowrap">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto pt-5 border-t border-white/10">
                <div class="sidebar-user-row flex items-center gap-3">
                    @include('partials.foto-profil', ['posisi' => 'bottom-full left-0 mb-2'])
                    <span class="sidebar-user-info min-w-0">
                        <span class="block truncate text-sm font-semibold">{{ $pengguna['nama'] }}</span>
                        <span class="text-xs text-white/60">{{ $pengguna['peran'] }}</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="sidebar-logout-btn mt-3 w-full rounded-xl border border-white/20 py-2.5 text-sm hover:bg-white/10 cursor-pointer flex items-center justify-center gap-2">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span class="sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- KONTEN UTAMA KANAN -->
    <div class="flex-1 min-w-0 space-y-4">
        <!-- Header Mobile -->
        <div class="lg:hidden flex items-center gap-3">
            @if ($logo)
                <img src="{{ asset('images/logo-sikap.png') }}" alt="" class="logo size-10 object-contain">
            @else
                <span class="size-10 shrink-0 rounded-xl bg-teal-700 grid place-items-center text-lg font-black">S</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="nama-sikap font-extrabold">SIKAP</div>
                <div class="text-[10px] text-white/70">Portal HR Administrator</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-white/20 px-3 py-2 text-xs">Keluar</button>
            </form>
            @include('partials.foto-profil', ['posisi' => 'top-full right-0 mt-2'])
        </div>

        <main class="space-y-4">@yield('content')</main>

        <footer class="pt-2 text-center text-xs text-white/40">SIKAP · Sistem Informasi Kinerja &amp; Apresiasi Pegawai</footer>
    </div>
</div>

<!-- Navigasi Bawah Mobile -->
<nav id="bawah" class="lg:hidden fixed inset-x-0 bottom-0 z-20 grid grid-cols-3 bg-[#0f211d] border-t border-white/10 pb-[env(safe-area-inset-bottom)]" aria-label="Menu HR">
    @foreach ($menuHr as [$rute, $label, $pendek, $ikon, $aktif])
        <a href="{{ route($rute) }}" class="flex flex-col items-center gap-1 py-2.5 text-[11px] {{ $aktif ? 'text-teal-200 font-semibold' : 'text-white/60' }}">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
            {{ $pendek }}
        </a>
    @endforeach
</nav>

<script>
document.getElementById('toggleSidebarBtn')?.addEventListener('click', () => {
    const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
    localStorage.setItem('sikap_sidebar_collapsed', collapsed ? '1' : '0');
});
function tutupMenuFoto(kecuali) {
    document.querySelectorAll('.menu-foto[open]').forEach(m => { if (!m.contains(kecuali)) m.open = false; });
}
document.addEventListener('click', e => tutupMenuFoto(e.target));
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupMenuFoto(null); });
</script>
@stack('scripts')
    @include('partials.toast')
</body>
</html>
