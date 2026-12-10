@if (session('error'))
    <div
        x-data="{ visible: true }"
        x-init="setTimeout(() => visible = false, 7000)"
        x-show="visible"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="-translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="-translate-y-2 opacity-0"
        class="fixed inset-x-4 top-24 z-[70] mx-auto max-w-md sm:top-28"
        role="alert"
        aria-live="assertive"
    >
        <div class="flex items-start gap-3 rounded-2xl border border-rosa-viejo/40 bg-white p-4 text-ink shadow-[0_16px_40px_rgba(59,42,42,0.18)]">
            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-blush text-bordo" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 8v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg>
            </span>
            <div class="flex-1 pt-0.5">
                <p class="text-sm font-bold text-bordo">Algo salió mal</p>
                <p class="mt-1 text-sm leading-5 text-ink/70">{{ session('error') }}</p>
            </div>
            <button type="button" @click="visible = false" class="rounded-full p-1 text-ink/50 transition hover:bg-blush hover:text-bordo" aria-label="Cerrar aviso">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>
@endif
