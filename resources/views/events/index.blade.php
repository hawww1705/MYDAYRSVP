<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Daftar Event</h1>
    </x-slot>

    <div
        x-data="{
            deleteModalOpen: false,
            deleteTargetName: '',
            deleteActionUrl: '',
            confirmDelete(name, url) {
                this.deleteTargetName = name;
                this.deleteActionUrl = url;
                this.deleteModalOpen = true;
            }
        }"
        class="space-y-6"
    >
        <!-- Toolbar -->
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <form method="GET" action="{{ route('events.index') }}" class="flex w-full items-center gap-2 sm:max-w-md">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama event, lokasi, atau slug..."
                    class="w-full rounded-xl border-slate-200 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                />
                <button
                    type="submit"
                    class="shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                >
                    Cari
                </button>
                @if ($search !== '')
                    <a
                        href="{{ route('events.index') }}"
                        class="shrink-0 text-xs font-medium text-slate-500 hover:text-slate-800"
                    >
                        Reset
                    </a>
                @endif
            </form>

            <a
                href="{{ route('events.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Event</span>
            </a>
        </div>

        <!-- Event List -->
        @if ($events->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                </div>
                <h3 class="mt-3 text-base font-semibold text-slate-900">
                    {{ $search !== '' ? 'Event tidak ditemukan' : 'Belum ada event terdaftar' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $search !== '' ? 'Coba kata kunci pencarian lain atau reset filter.' : 'Buat event pertama untuk mulai mengimpor daftar tamu dan mengatur RSVP.' }}
                </p>
                <a
                    href="{{ route('events.create') }}"
                    class="mt-5 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Buat Event
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($events as $event)
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-slate-300">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('events.guests.index', $event) }}" class="block truncate text-base font-bold text-slate-900 hover:text-indigo-600">
                                        {{ $event->name }}
                                    </a>
                                    <p class="mt-0.5 text-xs font-mono text-slate-400">{{ $event->slug }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700">
                                    {{ $event->pax_rule->label() }}
                                </span>
                            </div>

                            <div class="mt-3 space-y-1 text-xs text-slate-600">
                                <p>
                                    <span class="font-medium text-slate-500">Tanggal:</span>
                                    {{ $event->event_date?->translatedFormat('d M Y, H:i') }}
                                </p>
                                @if ($event->venue)
                                    <p class="truncate">
                                        <span class="font-medium text-slate-500">Lokasi:</span>
                                        {{ $event->venue }}
                                    </p>
                                @endif
                                @if (auth()->user()->isSuperAdmin())
                                    <p>
                                        <span class="font-medium text-slate-500">EO:</span>
                                        {{ $event->organization?->name }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-4 grid grid-cols-4 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                                <div>
                                    <p class="text-[11px] text-slate-500">Tamu</p>
                                    <p class="text-sm font-bold text-slate-900">{{ $event->guests_count }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-emerald-600">Hadir</p>
                                    <p class="text-sm font-bold text-emerald-700">{{ $event->attending_count }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-amber-600">Menunggu</p>
                                    <p class="text-sm font-bold text-amber-700">{{ $event->pending_count }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-rose-600">Tolak</p>
                                    <p class="text-sm font-bold text-rose-700">{{ $event->declined_count }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('events.guests.index', $event) }}"
                                    class="rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                >
                                    Daftar Tamu
                                </a>
                                <a
                                    href="{{ route('events.imports.index', $event) }}"
                                    class="rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                >
                                    Import Excel
                                </a>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <a
                                    href="{{ route('events.show', $event) }}"
                                    class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                >
                                    Detail
                                </a>
                                <a
                                    href="{{ route('events.edit', $event) }}"
                                    class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                >
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    @click="confirmDelete(@js($event->name), @js(route('events.destroy', $event)))"
                                    class="rounded-xl border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $events->links() }}
            </div>
        @endif

        <!-- Delete Confirmation Modal -->
        <div
            x-cloak
            x-show="deleteModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div x-show="deleteModalOpen" x-transition.opacity @click="deleteModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div x-show="deleteModalOpen" x-transition class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">Hapus Event?</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Anda yakin ingin menghapus event <span class="font-semibold text-slate-900" x-text="deleteTargetName"></span>? Seluruh data tamu dan riwayat import pada event ini akan ikut terhapus.
                </p>

                <form :action="deleteActionUrl" method="POST" class="mt-6 flex justify-end gap-3" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
                    >
                        <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus'">Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
