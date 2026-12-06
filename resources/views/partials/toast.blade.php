@php
    $toasts = [];
    foreach (['sukses', 'success', 'foto_sukses'] as $key) {
        if (session($key)) {
            $toasts[] = ['type' => 'success', 'message' => session($key)];
        }
    }
    if (session('error')) {
        $toasts[] = ['type' => 'error', 'message' => session('error')];
    }
    if ($errors->any()) {
        $toasts[] = ['type' => 'error', 'message' => $errors->first()];
    }
@endphp

<style>
    @keyframes toastBounceIn {
        0% {
            opacity: 0;
            transform: translateY(32px) scale(0.86);
        }
        55% {
            opacity: 1;
            transform: translateY(-9px) scale(1.03);
        }
        78% {
            transform: translateY(3px) scale(0.99);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @keyframes toastFadeOut {
        0% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
        100% {
            opacity: 0;
            transform: translateY(12px) scale(0.96);
        }
    }

    @keyframes toastProgress {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }

    .toast-enter {
        animation: toastBounceIn 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }

    .toast-leave {
        animation: toastFadeOut 0.45s ease forwards;
    }

    .toast-bar {
        transform-origin: left;
        animation: toastProgress 4s linear forwards;
    }

    .toast-item:hover .toast-bar {
        animation-play-state: paused;
    }
</style>

<div id="sikap-toast-container"
     class="fixed right-4 bottom-20 lg:right-6 lg:bottom-6 z-50 flex flex-col gap-2.5 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"
     aria-live="polite">
    @foreach ($toasts as $t)
        @php $isError = $t['type'] === 'error'; @endphp
        <div class="toast-item toast-enter pointer-events-auto relative overflow-hidden rounded-2xl border px-4 py-3.5 shadow-2xl backdrop-blur-md
                    {{ $isError
                        ? 'bg-[#2a1215]/95 border-red-400/35 text-red-50'
                        : 'bg-[#0f2622]/95 border-emerald-400/35 text-white' }}"
             role="{{ $isError ? 'alert' : 'status' }}">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full {{ $isError ? 'bg-red-500/20 text-red-300' : 'bg-emerald-400/20 text-emerald-300' }}">
                    @if ($isError)
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>
                    @else
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    @endif
                </span>
                <p class="flex-1 text-sm font-semibold leading-snug">{{ $t['message'] }}</p>
                <button type="button" onclick="tutupToast(this.closest('.toast-item'))"
                        class="text-xs opacity-60 hover:opacity-100 px-1 cursor-pointer" aria-label="Tutup">✕</button>
            </div>
            <div class="toast-bar absolute inset-x-0 bottom-0 h-1 {{ $isError ? 'bg-red-400/70' : 'bg-emerald-400/80' }}"></div>
        </div>
    @endforeach
</div>

<script>
function tutupToast(el) {
    if (!el || el.classList.contains('toast-leave')) return;
    el.classList.remove('toast-enter');
    el.classList.add('toast-leave');
    el.addEventListener('animationend', () => el.remove(), { once: true });
}

document.querySelectorAll('#sikap-toast-container .toast-item').forEach((el) => {
    let sisa = 4000;
    let mulai = Date.now();
    let timer = setTimeout(() => tutupToast(el), sisa);

    el.addEventListener('mouseenter', () => {
        clearTimeout(timer);
        sisa -= (Date.now() - mulai);
    });

    el.addEventListener('mouseleave', () => {
        mulai = Date.now();
        timer = setTimeout(() => tutupToast(el), Math.max(sisa, 800));
    });
});
</script>
