<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Dasbor</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Welcome Banner -->
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau seluruh event dan kesiapan daftar tamu RSVP Anda dalam satu tempat.
                </p>
            </div>
            <a
                href="{{ route('events.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Buat Event Baru</span>
            </a>
        </div>

        <!-- KPI Grid -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Event</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($stats['total_events']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Acara terdaftar pada organisasi aktif</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Tamu</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($stats['total_guests']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Akumulasi seluruh daftar undangan</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Terkonfirmasi Hadir</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($stats['attending_guests']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Total {{ number_format($stats['total_pax_confirmed']) }} pax hadir</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Menunggu / Tidak Hadir</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($stats['pending_guests']) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['declined_guests']) }} tamu menyatakan tidak hadir</p>
            </div>
        </div>

        <!-- Event List Card -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Event Terbaru</h3>
                    <p class="text-xs text-slate-500">Akses cepat ke daftar tamu dan import Excel.</p>
                </div>
                <a href="{{ route('events.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                    Lihat semua &rarr;
                </a>
            </div>

            @if ($recentEvents->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </div>
                    <h4 class="mt-3 text-sm font-semibold text-slate-900">Belum ada event</h4>
                    <p class="mt-1 text-sm text-slate-500">Mulai dengan membuat event pertama untuk mengimpor daftar tamu.</p>
                    <a
                        href="{{ route('events.create') }}"
                        class="mt-4 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Buat Event Pertama
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentEvents as $event)
                        <div class="flex flex-col gap-4 px-6 py-4 transition hover:bg-slate-50/70 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('events.guests.index', $event) }}" class="truncate text-sm font-semibold text-slate-900 hover:text-indigo-600">
                                        {{ $event->name }}
                                    </a>
                                    @if (auth()->user()->isSuperAdmin())
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ $event->organization?->name }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $event->event_date?->translatedFormat('d M Y, H:i') }}
                                    @if ($event->venue)
                                        &middot; {{ $event->venue }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700">
                                        {{ $event->guests_count }} Tamu
                                    </span>
                                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700">
                                        {{ $event->attending_count }} Hadir
                                    </span>
                                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 font-medium text-amber-700">
                                        {{ $event->pending_count }} Menunggu
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('events.guests.index', $event) }}"
                                        class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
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
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
