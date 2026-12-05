<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal HR Administrator') — SIKAP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .bg-sikap-sidebar { background-color: #1E3D37; }
        .bg-sikap-hero { background: linear-gradient(135deg, #16302B 0%, #244D44 100%); }
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">

<div class="flex min-h-screen">
    <!-- SIDEBAR KIRI -->
    <aside class="w-64 bg-sikap-sidebar text-white flex flex-col justify-between shrink-0 border-r border-emerald-900/50">
        <div>
            <div class="p-6 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-300 font-bold text-lg">
                    ✦
                </div>
                <span class="text-xl font-extrabold tracking-wide text-white">SIKAP</span>
            </div>

            <div class="mx-4 mb-6 p-3.5 rounded-xl bg-black/20 border border-white/10">
                <p class="text-[10px] uppercase tracking-wider text-emerald-200/70 font-semibold">Siklus Penilaian HR</p>
                <div class="flex items-center gap-2 mt-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs font-bold text-emerald-300">Portal HRD Aktif</span>
                </div>
            </div>

            <nav class="px-3 space-y-1.5 text-sm font-medium">
                <a href="{{ route('hr.dashboard') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('hr.dashboard') ? 'bg-emerald-500/25 text-white font-semibold border border-emerald-400/30' : 'text-emerald-100/75 hover:bg-white/5 hover:text-white' }}">
                    <span>⊞</span> Dashboard HR
                </a>

                <a href="{{ route('hr.periode') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('hr.periode') || request()->routeIs('hr.kuesioner') ? 'bg-emerald-500/25 text-white font-semibold border border-emerald-400/30' : 'text-emerald-100/75 hover:bg-white/5 hover:text-white' }}">
                    <span>🗓</span> Periode & Kuesioner
                </a>

                <a href="{{ route('hr.kompetensi') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('hr.kompetensi') ? 'bg-emerald-500/25 text-white font-semibold border border-emerald-400/30' : 'text-emerald-100/75 hover:bg-white/5 hover:text-white' }}">
                    <span>❖</span> Matriks Kompetensi
                </a>

                <a href="{{ route('hr.laporan') }}"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl transition {{ request()->routeIs('hr.laporan') ? 'bg-emerald-500/25 text-white font-semibold border border-emerald-400/30' : 'text-emerald-100/75 hover:bg-white/5 hover:text-white' }}">
                    <span>📊</span> Rekap Laporan 360
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-white/10">
            <a href="/" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm text-emerald-200/70 hover:text-white hover:bg-white/5 transition">
                <span>↪</span> Keluar Portal
            </a>
        </div>
    </aside>

    <!-- AREA KONTEN KANAN -->
    <div class="flex-1 flex flex-col min-w-0 bg-sikap-hero">
        <header class="px-8 py-4 flex items-center justify-between border-b border-white/10 text-white">
            <p class="text-xs font-medium text-emerald-200/80">Portal HR Administrator • WIB (UTC+7)</p>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2.5 bg-white/10 px-3 py-1.5 rounded-full border border-white/15">
                    <div class="w-7 h-7 rounded-full bg-emerald-500 text-white font-bold text-xs flex items-center justify-center">
                        HR
                    </div>
                    <div class="text-left leading-tight">
                        <p class="text-xs font-semibold">Rina Maharani (HRD)</p>
                        <p class="text-[10px] text-emerald-200/70">HR People Partner</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- NOTIFIKASI REALTIME SETIAP TOMBOL DIKLIK -->
        @if(session('success'))
        <div class="mx-8 mt-4 p-3.5 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold flex items-center justify-between shadow-lg">
            <span>✅ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="font-extrabold px-2">✕</button>
        </div>
        @endif

        @if(session('error') || $errors->any())
        <div class="mx-8 mt-4 p-3.5 rounded-xl bg-rose-600 text-white text-xs font-bold flex items-center justify-between shadow-lg">
            <span>⚠️ {{ session('error') ?? $errors->first() }}</span>
            <button onclick="this.parentElement.remove()" class="font-extrabold px-2">✕</button>
        </div>
        @endif

        <main class="flex-1">
            @yield('content')
        </main>
    </div>
</div>

</body>
</html>