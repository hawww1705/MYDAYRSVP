@php
    $initialToasts = [];
    if (session('success')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('success')];
    }
    if (session('error')) {
        $initialToasts[] = ['type' => 'error', 'message' => session('error')];
    }
    if (session('warning')) {
        $initialToasts[] = ['type' => 'warning', 'message' => session('warning')];
    }
    if (session('status')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('status')];
    }
@endphp

<div
    x-data="{
        toasts: @js($initialToasts).map((t, i) => ({ id: Date.now() + i, ...t })),
        add(type, message) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type, message });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        init() {
            this.toasts.forEach(t => setTimeout(() => this.remove(t.id), 4500));
        }
    }"
    @toast.window="add($event.detail.type || 'success', $event.detail.message)"
    class="pointer-events-none fixed inset-x-4 top-4 z-50 flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6 sm:w-96"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-x-4"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full items-start gap-3 rounded-xl border bg-white p-4 shadow-lg ring-1 ring-slate-900/5"
            :class="{
                'border-emerald-200': toast.type === 'success',
                'border-rose-200': toast.type === 'error',
                'border-amber-200': toast.type === 'warning'
            }"
        >
            <div
                class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                :class="{
                    'bg-emerald-50 text-emerald-600': toast.type === 'success',
                    'bg-rose-50 text-rose-600': toast.type === 'error',
                    'bg-amber-50 text-amber-600': toast.type === 'warning'
                }"
            >
                <template x-if="toast.type === 'success'">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </template>
                <template x-if="toast.type === 'warning'">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126Z" />
                    </svg>
                </template>
            </div>

            <p class="flex-1 text-sm font-medium text-slate-700" x-text="toast.message"></p>

            <button
                type="button"
                @click="remove(toast.id)"
                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                aria-label="Tutup notifikasi"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>
</div>
