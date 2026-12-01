<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Import Tamu Excel</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'imports'])

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Upload Form Card -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Unggah Daftar Tamu</h3>
                    <p class="mt-0.5 text-sm text-slate-500">Langkah 1 dari 2: Unggah file untuk melihat preview dan validasi per baris.</p>
                </div>
                <a
                    href="{{ route('events.imports.template', $event) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh Template (.xlsx)</span>
                </a>
            </div>

            <form
                method="POST"
                action="{{ route('events.imports.preview', $event) }}"
                enctype="multipart/form-data"
                x-data="{ fileName: '', submitting: false }"
                @submit="submitting = true"
                class="mt-6 space-y-4"
            >
                @csrf

                <label
                    for="excel-file"
                    class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-6 py-10 text-center transition hover:border-indigo-400 hover:bg-indigo-50/30"
                >
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-700" x-text="fileName || 'Pilih file Excel (.xlsx, .xls, .csv)'"></p>
                    <p class="mt-1 text-xs text-slate-500">Maksimal 10 MB. Kolom wajib: nama, pax. Kolom no_wa &amp; kategori opsional.</p>

                    <input
                        id="excel-file"
                        type="file"
                        name="file"
                        accept=".xlsx,.xls,.csv"
                        required
                        class="sr-only"
                        @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                    />
                </label>

                <x-input-error :messages="$errors->get('file')" />
                <x-input-error :messages="$errors->get('preview_token')" />

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:opacity-60"
                    >
                        <svg x-cloak x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memeriksa Data...' : 'Preview & Validasi'">Preview &amp; Validasi</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Guide Card -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900">Aturan Format Kolom</h3>
            <ul class="mt-4 space-y-3 text-xs text-slate-600">
                <li class="rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold text-slate-900">nama</span> (Wajib)
                    <p class="mt-0.5 text-slate-500">Nama lengkap tamu undangan.</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold text-slate-900">no_wa</span> (Opsional, unik per event jika diisi)
                    <p class="mt-0.5 text-slate-500">Boleh dikosongkan. Jika diisi (<code class="font-mono">0812...</code> / <code class="font-mono">+62812...</code>), otomatis dinormalisasi menjadi <code class="font-mono">62812...</code>.</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold text-slate-900">pax</span> (Wajib)
                    <p class="mt-0.5 text-slate-500">Alokasi jumlah orang (angka bulat minimal 1).</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-3">
                    <span class="font-semibold text-slate-900">kategori</span> (Opsional)
                    <p class="mt-0.5 text-slate-500">Misalnya: VIP, Keluarga, Media, Partner.</p>
                </li>
            </ul>
        </div>
    </div>

    <!-- Import History -->
    <div class="mt-6 rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="border-b border-slate-100 px-6 py-4">
            <h3 class="text-base font-bold text-slate-900">Riwayat Import Batch</h3>
            <p class="text-xs text-slate-500">Ringkasan seluruh proses import beserta laporan baris gagal.</p>
        </div>

        @if ($batches->isEmpty())
            <div class="px-6 py-10 text-center">
                <p class="text-sm font-medium text-slate-600">Belum ada riwayat import untuk event ini.</p>
                <p class="mt-1 text-xs text-slate-400">Unggah file Excel di atas untuk menambahkan banyak tamu sekaligus.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($batches as $batch)
                    <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between {{ session('last_batch_id') === $batch->id ? 'bg-indigo-50/40' : '' }}">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $batch->file_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Diimpor pada {{ $batch->created_at?->translatedFormat('d M Y, H:i') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                Total: {{ $batch->total_rows }}
                            </span>
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                Berhasil: {{ $batch->success_rows }}
                            </span>
                            @if ($batch->failed_rows > 0)
                                <span class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">
                                    Gagal: {{ $batch->failed_rows }}
                                </span>
                                <a
                                    href="{{ route('events.imports.failed-report', [$event, $batch]) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    <span>Unduh Laporan Gagal</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($batches->hasPages())
                <div class="border-t border-slate-100 px-6 py-4">
                    {{ $batches->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
