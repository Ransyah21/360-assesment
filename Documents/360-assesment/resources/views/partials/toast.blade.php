@php
    $pesanSukses = session('success') ?? session('foto_sukses');
    $pesanError = session('error');
@endphp

@if ($pesanSukses || $pesanError)
<div id="sikapNotifStack" class="fixed bottom-20 lg:bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none">
    @if ($pesanSukses)
        <div class="sikap-notif pointer-events-auto flex items-start gap-3 rounded-2xl bg-emerald-950/95 text-white border border-teal-400/40 p-3.5 shadow-2xl backdrop-blur-md">
            <span class="size-7 rounded-xl bg-teal-400/20 text-teal-300 grid place-items-center shrink-0 mt-0.5">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
            <div class="flex-1 min-w-0 text-xs leading-relaxed">
                <p class="font-bold text-teal-300">Berhasil</p>
                <p class="text-white/90 mt-0.5">{{ $pesanSukses }}</p>
            </div>
            <button type="button" onclick="this.closest('.sikap-notif').remove()" aria-label="Tutup notifikasi"
                    class="size-6 rounded-lg hover:bg-white/15 text-white/70 hover:text-white grid place-items-center shrink-0 cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($pesanError)
        <div class="sikap-notif pointer-events-auto flex items-start gap-3 rounded-2xl bg-rose-950/95 text-white border border-rose-400/40 p-3.5 shadow-2xl backdrop-blur-md">
            <span class="size-7 rounded-xl bg-rose-500/25 text-rose-300 grid place-items-center shrink-0 mt-0.5">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
            </span>
            <div class="flex-1 min-w-0 text-xs leading-relaxed">
                <p class="font-bold text-rose-300">Perhatian</p>
                <p class="text-white/90 mt-0.5">{{ $pesanError }}</p>
            </div>
            <button type="button" onclick="this.closest('.sikap-notif').remove()" aria-label="Tutup notifikasi"
                    class="size-6 rounded-lg hover:bg-white/15 text-white/70 hover:text-white grid place-items-center shrink-0 cursor-pointer">&times;</button>
        </div>
    @endif
</div>
@endif