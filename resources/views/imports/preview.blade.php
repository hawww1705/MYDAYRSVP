<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Preview Import Excel</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'imports'])

    <div x-data="{ filter: 'all', submitting: false }" class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Baris File</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $preview['total_rows'] }}</p>
                <p class="mt-1 truncate text-xs text-slate-500">{{ $preview['file_name'] }}</p>
            </div>

            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Baris Valid (Siap Impor)</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $preview['valid_count'] }}</p>
                <p class="mt-1 text-xs text-emerald-600">Nomor sudah dinormalisasi ke 628...</p>
            </div>

            <div class="rounded-2xl border border-rose-200/80 bg-rose-50/50 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-700">Baris Gagal / Ditolak</p>
                <p class="mt-2 text-2xl font-bold text-rose-700">{{ $preview['failed_count'] }}</p>
                <p class="mt-1 text-xs text-rose-600">Tidak akan dimasukkan saat konfirmasi</p>
            </div>
        </div>

        @if ($preview['failed_count'] > 0)
            <div class="flex flex-col gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-rose-800">
                        Ditemukan {{ $preview['failed_count'] }} baris yang tidak valid atau duplikat.
                    </p>
                    <p class="text-xs text-rose-700">
                        Anda tetap dapat melanjutkan import baris yang valid, lalu mengunduh laporan baris gagal untuk diperbaiki.
                    </p>
                </div>
                <a
                    href="{{ route('events.imports.preview-failed-report', [$event, $preview['token']]) }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-rose-300 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh Laporan Gagal</span>
                </a>
            </div>
        @endif

        <!-- Preview Table -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-sm font-bold text-slate-900">Hasil Validasi per Baris</h3>

                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                    <button
                        type="button"
                        @click="filter = 'all'"
                        :class="filter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        Semua ({{ $preview['total_rows'] }})
                    </button>
                    <button
                        type="button"
                        @click="filter = 'valid'"
                        :class="filter === 'valid' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        Valid ({{ $preview['valid_count'] }})
                    </button>
                    <button
                        type="button"
                        @click="filter = 'failed'"
                        :class="filter === 'failed' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        Gagal ({{ $preview['failed_count'] }})
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Baris</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">No. HP</th>
                            <th class="hidden px-4 py-3 sm:table-cell">Pax</th>
                            <th class="hidden px-4 py-3 md:table-cell">Kategori</th>
                            <th class="px-4 py-3">Status &amp; Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($preview['rows'] as $row)
                            <tr
                                x-show="filter === 'all' || (filter === 'valid' && {{ $row['valid'] ? 'true' : 'false' }}) || (filter === 'failed' && {{ $row['valid'] ? 'false' : 'true' }})"
                                class="{{ $row['valid'] ? 'bg-white' : 'bg-rose-50/40' }}"
                            >
                                <td class="whitespace-nowrap px-4 py-3 text-xs font-mono text-slate-500">
                                    #{{ $row['row'] }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $row['name'] !== '' ? $row['name'] : '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    <span class="font-mono text-slate-500">{{ $row['raw_phone'] !== '' ? $row['raw_phone'] : '-' }}</span>
                                    @if ($row['normalized_phone'])
                                        <span class="block font-mono font-semibold text-emerald-700">
                                            &rarr; {{ $row['normalized_phone'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap px-4 py-3 text-slate-700 sm:table-cell">
                                    {{ $row['pax'] !== '' ? $row['pax'] : '-' }}
                                </td>
                                <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-slate-600 md:table-cell">
                                    {{ $row['category'] ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['valid'])
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                            Valid
                                        </span>
                                    @else
                                        <div class="space-y-1">
                                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-600/20">
                                                Ditolak
                                            </span>
                                            <p class="text-xs text-rose-700">{{ $row['reason'] }}</p>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bottom Action Bar -->
        <div class="flex flex-col-reverse gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <a
                href="{{ route('events.imports.index', $event) }}"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
                Batal / Unggah Ulang
            </a>

            <form method="POST" action="{{ route('events.imports.confirm', $event) }}" @submit="submitting = true">
                @csrf
                <input type="hidden" name="preview_token" value="{{ $preview['token'] }}" />

                <button
                    type="submit"
                    @disabled($preview['valid_count'] === 0)
                    :disabled="submitting || {{ $preview['valid_count'] === 0 ? 'true' : 'false' }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    <svg x-cloak x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Menyimpan Tamu...' : 'Konfirmasi & Impor {{ $preview['valid_count'] }} Tamu Valid'">
                        Konfirmasi &amp; Impor {{ $preview['valid_count'] }} Tamu Valid
                    </span>
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
