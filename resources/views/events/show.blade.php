<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Dashboard Event</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'overview'])

    <div
        x-data="eventDashboard({
            initialData: @js($initialDashboardPayload),
            refreshUrl: @js(route('events.show', $event)),
            reminderModalInitial: {{ $errors->has('reminder_template') ? 'true' : 'false' }}
        })"
        x-init="startAutoRefresh()"
        class="space-y-6"
    >
        <!-- Auto-Refresh Toolbar -->
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5 text-xs text-slate-600">
                <span class="relative flex h-2.5 w-2.5">
                    <span x-show="autoRefresh" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full" :class="autoRefresh ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                </span>
                <span>
                    Auto-refresh tiap <strong>15 detik</strong>
                    &middot; Diperbarui: <span class="font-mono font-semibold text-slate-800" x-text="refreshedAt"></span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="toggleAutoRefresh()"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <span x-text="autoRefresh ? 'Jeda Auto-refresh' : 'Aktifkan Auto-refresh'"></span>
                </button>
                <button
                    type="button"
                    @click="refreshStats()"
                    :disabled="refreshing"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50"
                >
                    <svg :class="refreshing ? 'animate-spin' : ''" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span x-text="refreshing ? 'Memperbarui...' : 'Segarkan'">Segarkan</span>
                </button>
                <a
                    href="{{ route('events.exports.rsvp', $event) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Export Excel RSVP</span>
                </a>
            </div>
        </div>

        <!-- 8 Metric Cards -->
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Tamu</p>
                <p class="mt-2 text-3xl font-bold text-slate-900" x-text="stats.total_guests">{{ $stats['total_guests'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Alokasi <span x-text="stats.total_pax_allocated">{{ $stats['total_pax_allocated'] }}</span> pax</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Hadir</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700" x-text="stats.attending_guests">{{ $stats['attending_guests'] }}</p>
                <p class="mt-1 text-xs text-slate-500"><span x-text="stats.attending_percentage">{{ $stats['attending_percentage'] }}</span>% dari total tamu</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Tidak Hadir</p>
                <p class="mt-2 text-3xl font-bold text-rose-700" x-text="stats.declined_guests">{{ $stats['declined_guests'] }}</p>
                <p class="mt-1 text-xs text-slate-500"><span x-text="stats.declined_percentage">{{ $stats['declined_percentage'] }}</span>% dari total tamu</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Belum Menjawab</p>
                <p class="mt-2 text-3xl font-bold text-amber-700" x-text="stats.pending_guests">{{ $stats['pending_guests'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Menunggu konfirmasi</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Pax Terkonfirmasi</p>
                <p class="mt-2 text-3xl font-bold text-indigo-700" x-text="stats.total_pax_confirmed">{{ $stats['total_pax_confirmed'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Total orang akan hadir</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Persentase Respons</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">
                    <span x-text="stats.response_percentage">{{ $stats['response_percentage'] }}</span>%
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    <span x-text="stats.responded_guests">{{ $stats['responded_guests'] }}</span> dari <span x-text="stats.total_guests">{{ $stats['total_guests'] }}</span> tamu
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-cyan-600">Link Terkirim</p>
                <p class="mt-2 text-3xl font-bold text-cyan-700">
                    <span x-text="stats.sent_percentage">{{ $stats['sent_percentage'] }}</span>%
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    <span x-text="stats.sent_guests">{{ $stats['sent_guests'] }}</span> tamu sudah dikirimi link
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-violet-600">Undangan Dibuka</p>
                <p class="mt-2 text-3xl font-bold text-violet-700">
                    <span x-text="stats.opened_percentage">{{ $stats['opened_percentage'] }}</span>%
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    <span x-text="stats.opened_guests">{{ $stats['opened_guests'] }}</span> tamu telah membuka
                </p>
            </div>
        </div>

        <!-- Progress Bar Respons RSVP & Distribusi Link -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Progres Respons Undangan</h3>
                    <p class="text-xs text-slate-500">Proporsi tamu yang sudah memberikan konfirmasi Hadir maupun Tidak Hadir melalui undangan digital.</p>
                </div>
                <span class="text-sm font-bold text-indigo-700">
                    <span x-text="stats.response_percentage">{{ $stats['response_percentage'] }}</span>% Terkumpul
                </span>
            </div>

            <div class="mt-4 flex h-4 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                    class="bg-emerald-500 transition-all duration-500"
                    :style="'width: ' + stats.attending_percentage + '%'"
                    title="Hadir"
                ></div>
                <div
                    class="bg-rose-500 transition-all duration-500"
                    :style="'width: ' + stats.declined_percentage + '%'"
                    title="Tidak Hadir"
                ></div>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-600">
                <div class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    <span>Hadir (<span x-text="stats.attending_guests">{{ $stats['attending_guests'] }}</span>)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                    <span>Tidak Hadir (<span x-text="stats.declined_guests">{{ $stats['declined_guests'] }}</span>)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                    <span>Belum Menjawab (<span x-text="stats.pending_guests">{{ $stats['pending_guests'] }}</span>)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-cyan-500"></span>
                    <span>Link Terkirim (<span x-text="stats.sent_percentage">{{ $stats['sent_percentage'] }}</span>%)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span>
                    <span>Sudah Dibuka (<span x-text="stats.opened_percentage">{{ $stats['opened_percentage'] }}</span>%)</span>
                </div>
            </div>
        </div>

        <!-- Daftar Belum Menjawab, Google Sheets, Wishes & Logs -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <!-- Daftar Tamu Belum Menjawab + Tombol Pengingat WA -->
                <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <div class="flex flex-col gap-2 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2.5">
                            <h3 class="text-base font-bold text-slate-900">Tamu Belum Menjawab</h3>
                            <span
                                class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800"
                                x-text="stats.pending_guests"
                            >{{ $stats['pending_guests'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="reminderModalOpen = true"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Edit Template Pengingat
                            </button>
                            <a href="{{ route('events.guests.index', ['event' => $event, 'rsvp_status' => 'pending']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                Semua &rarr;
                            </a>
                        </div>
                    </div>

                    <template x-if="pendingGuests.length === 0">
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm font-semibold text-slate-700">Seluruh tamu sudah memberikan respons RSVP.</p>
                        </div>
                    </template>

                    <div class="divide-y divide-slate-100" x-show="pendingGuests.length > 0">
                        <template x-for="guest in pendingGuests" :key="guest.id">
                            <div class="flex flex-col gap-3 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a :href="guest.show_url" class="truncate text-sm font-semibold text-slate-900 hover:text-indigo-600" x-text="guest.name"></a>
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1"
                                            :class="guest.link_status_badge"
                                            x-text="guest.link_status_label"
                                        ></span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        <span class="font-mono" x-text="guest.phone || 'Tanpa No. WA'"></span>
                                        &middot; Alokasi <span x-text="guest.pax_allocated"></span> pax
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a
                                        :href="guest.whatsapp_reminder_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                    >
                                        <span>Kirim Pengingat WA</span>
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Ucapan & Doa Terbaru -->
                <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div class="flex items-center gap-2.5">
                            <h3 class="text-base font-bold text-slate-900">Ucapan &amp; Doa Tamu</h3>
                            <span
                                class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700"
                                x-text="stats.wishes_count"
                            >{{ $stats['wishes_count'] }}</span>
                        </div>
                        <a href="{{ route('events.wishes.index', $event) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Moderasi &rarr;
                        </a>
                    </div>

                    <template x-if="recentWishes.length === 0">
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm font-semibold text-slate-700">Belum ada ucapan dari tamu.</p>
                        </div>
                    </template>

                    <div class="divide-y divide-slate-100" x-show="recentWishes.length > 0">
                        <template x-for="wish in recentWishes" :key="wish.id">
                            <div class="px-6 py-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900" x-text="wish.sender_name"></span>
                                        <span x-show="wish.is_pinned" class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Disematkan</span>
                                    </div>
                                    <span class="text-xs text-slate-400" x-text="wish.created_at"></span>
                                </div>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600" x-text="wish.message"></p>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Aktivitas RSVP Terbaru -->
                <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <h3 class="text-base font-bold text-slate-900">Riwayat Perubahan RSVP Terbaru</h3>
                        <a href="{{ route('events.guests.index', $event) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Kelola Tamu &rarr;
                        </a>
                    </div>

                    <template x-if="recentLogs.length === 0">
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm font-semibold text-slate-700">Belum ada aktivitas RSVP tercatat.</p>
                        </div>
                    </template>

                    <div class="divide-y divide-slate-100" x-show="recentLogs.length > 0">
                        <template x-for="log in recentLogs" :key="log.id">
                            <div class="flex flex-col gap-1 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900" x-text="log.guest_name"></span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600" x-text="log.source_label"></span>
                                        <span class="text-xs font-medium text-indigo-700" x-text="(log.from_status_label || '-') + ' → ' + (log.to_status_label || '-')"></span>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-slate-500" x-text="log.note || '-'"></p>
                                </div>
                                <span class="shrink-0 text-xs text-slate-400" x-text="log.created_at"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Info Undangan & Sinkronisasi Google Sheets -->
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <h3 class="text-base font-bold text-slate-900">Informasi Undangan</h3>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Organisasi EO</dt>
                            <dd class="font-semibold text-slate-900">{{ $event->organization?->name }}</dd>
                        </div>
                        @if ($event->couple_title || $event->groom_name || $event->bride_name)
                            <div>
                                <dt class="text-xs text-slate-500">Mempelai</dt>
                                <dd class="font-semibold text-slate-900">
                                    {{ $event->couple_title ?: trim($event->groom_name.' & '.$event->bride_name, ' &') }}
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-slate-500">Tema Undangan</dt>
                            <dd class="font-medium text-slate-800">{{ $event->theme?->name ?? 'Bawaan Sistem' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Status Publikasi</dt>
                            <dd class="font-medium text-slate-800">{{ $event->is_published ? 'Dipublikasikan' : 'Draf' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Batas RSVP</dt>
                            <dd class="font-medium text-slate-800">{{ $event->rsvp_deadline?->translatedFormat('d M Y, H:i') ?? 'Tidak ditentukan' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Sinkronisasi Google Sheets (Opsional) -->
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Sinkronisasi Google Sheets</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Opsional. Otomatis tambah/perbarui baris saat tamu mengisi RSVP.</p>
                    </div>

                    @if ($serviceAccountEmail)
                        <div class="rounded-xl bg-emerald-50 p-3 text-xs text-emerald-800">
                            <p class="font-semibold">Service Account Terpasang</p>
                            <p class="mt-0.5 break-all font-mono text-[11px]">Bagikan spreadsheet sebagai Editor ke: <strong>{{ $serviceAccountEmail }}</strong></p>
                        </div>
                    @else
                        <div class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                            Kredensial JSON Service Account organisasi belum diatur. Tempel JSON di bawah untuk mengaktifkan.
                        </div>
                    @endif

                    @if (! empty($event->content['last_sheet_error']))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                            <p class="font-semibold">Error Sinkron Terakhir ({{ $event->content['last_sheet_error_at'] ?? '' }}):</p>
                            <p class="mt-0.5">{{ $event->content['last_sheet_error'] }}</p>
                        </div>
                    @endif

                    @if ($event->last_sheet_synced_at)
                        <p class="text-xs text-slate-500">
                            Sinkron terakhir: <strong class="text-slate-700">{{ $event->last_sheet_synced_at->translatedFormat('d M Y, H:i') }}</strong>
                        </p>
                    @endif

                    <form method="POST" action="{{ route('events.sheets.update', $event) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="sheets_enabled" value="1" @checked(old('sheets_enabled', $event->sheets_enabled)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            <span>Aktifkan sinkronisasi otomatis</span>
                        </label>

                        <div>
                            <x-input-label for="sheets_spreadsheet_id" value="Spreadsheet ID" />
                            <input
                                id="sheets_spreadsheet_id"
                                type="text"
                                name="sheets_spreadsheet_id"
                                value="{{ old('sheets_spreadsheet_id', $event->sheets_spreadsheet_id) }}"
                                placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms"
                                class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs"
                            />
                        </div>

                        <div>
                            <x-input-label for="google_sheet_tab" value="Nama Tab Sheet (Opsional)" />
                            <input
                                id="google_sheet_tab"
                                type="text"
                                name="google_sheet_tab"
                                value="{{ old('google_sheet_tab', $event->google_sheet_tab) }}"
                                placeholder="Sheet1"
                                class="mt-1 w-full rounded-xl border-slate-200 text-xs"
                            />
                        </div>

                        <div>
                            <x-input-label for="google_sheets_credentials" value="Kredensial JSON Service Account (Terenkripsi)" />
                            <textarea
                                id="google_sheets_credentials"
                                name="google_sheets_credentials"
                                rows="2"
                                placeholder="{{ $serviceAccountEmail ? 'Biarkan kosong jika tidak ingin mengganti JSON...' : 'Tempel isi file credentials.json Google Cloud di sini...' }}"
                                class="mt-1 w-full rounded-xl border-slate-200 font-mono text-[11px]"
                            ></textarea>
                            <x-input-error :messages="$errors->get('google_sheets_credentials')" class="mt-1" />
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Simpan Pengaturan Sheets
                        </button>
                    </form>

                    <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                        <form method="POST" action="{{ route('events.sheets.test', $event) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                Tes Koneksi
                            </button>
                        </form>
                        <form method="POST" action="{{ route('events.sheets.resync', $event) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                Sinkron Ulang Semua
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Edit Template Pengingat WA -->
        <div
            x-cloak
            x-show="reminderModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div x-show="reminderModalOpen" x-transition.opacity @click="reminderModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div x-show="reminderModalOpen" x-transition class="relative z-10 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Edit Template Pengingat RSVP</h3>
                    <button type="button" @click="reminderModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('events.reminder-template.update', $event) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <p class="text-xs text-slate-500">
                        Variabel tersedia: <code class="font-mono font-semibold text-indigo-700">{nama}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{link}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{acara}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{tanggal}</code>.
                    </p>

                    <div>
                        <textarea
                            name="reminder_template"
                            rows="6"
                            required
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >{{ old('reminder_template', $reminderTemplate) }}</textarea>
                        <x-input-error :messages="$errors->get('reminder_template')" class="mt-1" />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="reminderModalOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Template Pengingat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function eventDashboard({ initialData, refreshUrl, reminderModalInitial }) {
            return {
                stats: initialData.stats,
                pendingGuests: initialData.pending_guests,
                recentWishes: initialData.recent_wishes,
                recentLogs: initialData.recent_logs,
                refreshedAt: initialData.refreshed_at,
                reminderModalOpen: Boolean(reminderModalInitial),
                autoRefresh: true,
                refreshing: false,
                timerId: null,

                startAutoRefresh() {
                    this.stopAutoRefresh();
                    this.timerId = setInterval(() => {
                        if (this.autoRefresh && !document.hidden) {
                            this.refreshStats();
                        }
                    }, 15000);
                },

                stopAutoRefresh() {
                    if (this.timerId) {
                        clearInterval(this.timerId);
                        this.timerId = null;
                    }
                },

                toggleAutoRefresh() {
                    this.autoRefresh = !this.autoRefresh;
                },

                async refreshStats() {
                    if (this.refreshing) return;
                    this.refreshing = true;

                    try {
                        const res = await fetch(refreshUrl, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.stats = data.stats;
                        this.pendingGuests = data.pending_guests;
                        this.recentWishes = data.recent_wishes;
                        this.recentLogs = data.recent_logs;
                        this.refreshedAt = data.refreshed_at;
                    } finally {
                        this.refreshing = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>
