<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Daftar Tamu &amp; Link Undangan</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'guests'])

    <div
        x-data="guestWorkspace({
            addOpenInitial: {{ $errors->hasAny(['name', 'phone', 'pax_allocated', 'category', 'guest_note']) ? 'true' : 'false' }},
            templateOpenInitial: {{ $errors->has('whatsapp_template') ? 'true' : 'false' }},
            csrfToken: '{{ csrf_token() }}',
            paxRule: '{{ $event->pax_rule->value }}',
            bulkMessagesUrl: @js(route('events.guests.bulk-messages', $event))
        })"
        class="space-y-6"
    >
        <!-- Summary Mini Cards -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Tamu</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ number_format($summary['total']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Alokasi {{ number_format($summary['pax_allocated']) }} pax</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Hadir</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ number_format($summary['attending']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['pax_confirmed']) }} pax terkonfirmasi</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Link Undangan</p>
                <p class="mt-1.5 text-2xl font-bold text-indigo-700">{{ number_format($summary['opened']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Sudah dibuka &middot; {{ number_format($summary['sent']) }} terkirim</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Menunggu / Tolak</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-700">{{ number_format($summary['pending']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['declined']) }} tidak hadir</p>
            </div>
        </div>

        <!-- Search, Filter & Action Bar -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <div class="flex flex-col gap-4">
                <form method="GET" action="{{ route('events.guests.index', $event) }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center">
                    <div class="sm:col-span-2 lg:w-64">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nama, 628..., kode akses, kategori"
                            class="w-full rounded-xl border-slate-200 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <select
                        name="rsvp_status"
                        aria-label="Filter Status RSVP"
                        class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Semua Status RSVP</option>
                        @foreach ($rsvpStatuses as $status)
                            <option value="{{ $status->value }}" @selected($rsvpStatus === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="link_status"
                        aria-label="Filter Status Link"
                        class="rounded-xl border-slate-200 text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Semua Status Link</option>
                        <option value="unsent" @selected($linkStatus === 'unsent')>Belum Dikirim</option>
                        <option value="sent" @selected($linkStatus === 'sent')>Terkirim (Belum Dibuka)</option>
                        <option value="opened" @selected($linkStatus === 'opened')>Sudah Dibuka</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 lg:flex-none"
                        >
                            Terapkan
                        </button>
                        @if ($search !== '' || $rsvpStatus !== '' || $linkStatus !== '')
                            <a
                                href="{{ route('events.guests.index', $event) }}"
                                class="rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="templateModalOpen = true"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <span>Edit Template Pesan WA</span>
                        </button>
                        <button
                            type="button"
                            @click="copyBulkMessages()"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                        >
                            <span>Salin Pesan Semua Tamu</span>
                        </button>
                        <a
                            href="{{ route('events.exports.guest-links', $event) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                            <span>Export Excel Link (.xlsx)</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="addModalOpen = true"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 sm:text-sm"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Tambah Tamu</span>
                        </button>

                        <a
                            href="{{ route('events.imports.index', $event) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 sm:text-sm"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                            <span>Import Excel</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Guests Table -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            @if ($guests->isEmpty())
                <div class="px-6 py-14 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </div>
                    <h3 class="mt-3 text-base font-semibold text-slate-900">
                        {{ ($search !== '' || $rsvpStatus !== '' || $linkStatus !== '') ? 'Tidak ada tamu yang cocok' : 'Belum ada tamu pada event ini' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ ($search !== '' || $rsvpStatus !== '' || $linkStatus !== '') ? 'Coba ubah kata kunci pencarian atau filter status.' : 'Import daftar tamu dari Excel atau tambahkan tamu secara manual.' }}
                    </p>
                </div>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5 sm:px-6">Tamu</th>
                            <th class="hidden px-4 py-3.5 md:table-cell">Kode Akses</th>
                            <th class="hidden px-4 py-3.5 md:table-cell">Pax</th>
                            <th class="px-4 py-3.5">Status RSVP</th>
                            <th class="hidden px-4 py-3.5 lg:table-cell">Status Link</th>
                            <th class="px-4 py-3.5 text-right sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($guests as $guest)
                            <tr
                                @click="openDrawer(@js(route('events.guests.show', [$event, $guest])))"
                                class="cursor-pointer transition hover:bg-indigo-50/30"
                            >
                                <td class="px-4 py-3.5 sm:px-6">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-900">{{ $guest->name }}</span>
                                        @if ($guest->is_unregistered)
                                            <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                Tidak Terdaftar
                                            </span>
                                        @endif
                                        @if ($guest->category)
                                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                {{ $guest->category }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">
                                        {{ $guest->phone ?: 'Tanpa No. WA' }}
                                    </p>
                                </td>

                                <td class="hidden whitespace-nowrap px-4 py-3.5 md:table-cell">
                                    <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">
                                        {{ $guest->access_code }}
                                    </span>
                                </td>

                                <td class="hidden whitespace-nowrap px-4 py-3.5 text-xs text-slate-700 md:table-cell">
                                    <span class="font-semibold text-slate-900">{{ $guest->pax_confirmed ?? '-' }}</span>
                                    <span class="text-slate-400">/ {{ $guest->pax_allocated }}</span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $guest->rsvp_status->badgeClasses() }}">
                                        {{ $guest->rsvp_status->label() }}
                                    </span>
                                </td>

                                <td class="hidden whitespace-nowrap px-4 py-3.5 lg:table-cell">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 {{ $guest->linkStatusBadgeClasses() }}">
                                        {{ $guest->linkStatusLabel() }}
                                        @if ($guest->open_count > 0)
                                            ({{ $guest->open_count }}x)
                                        @endif
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-right sm:px-6" @click.stop>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="copyLink(@js($guest->invitationUrl()), @js($guest->name))"
                                            class="inline-flex items-center rounded-xl border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                        >
                                            Salin Link
                                        </button>

                                        <a
                                            href="{{ $guest->whatsappShareUrl($event) }}"
                                            target="_blank"
                                            rel="noopener"
                                            @click="promptMarkSent(@js($guest->id), @js($guest->name), @js(route('events.guests.mark-sent', [$event, $guest])))"
                                            class="hidden items-center rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 sm:inline-flex"
                                        >
                                            WhatsApp
                                        </a>

                                        <button
                                            type="button"
                                            @click="openDrawer(@js(route('events.guests.show', [$event, $guest])))"
                                            class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            <span>Detail</span>
                                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($guests->hasPages())
                    <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
                        {{ $guests->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- Prompt Konfirmasi Tandai Terkirim setelah klik WhatsApp -->
        <div
            x-cloak
            x-show="pendingMarkSentGuest !== null"
            class="fixed bottom-5 right-5 z-40 w-full max-w-sm rounded-2xl border border-emerald-200 bg-white p-4 shadow-xl"
        >
            <p class="text-xs font-semibold text-slate-900">
                Konfirmasi Pengiriman untuk <span class="text-emerald-700" x-text="pendingMarkSentGuest?.name"></span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Sudah mengirim pesan WhatsApp ke tamu ini?</p>
            <div class="mt-3 flex justify-end gap-2">
                <button
                    type="button"
                    @click="pendingMarkSentGuest = null"
                    class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                >
                    Belum
                </button>
                <button
                    type="button"
                    @click="confirmMarkSent()"
                    :disabled="markingSent"
                    class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                >
                    <span x-text="markingSent ? 'Menyimpan...' : 'Tandai Terkirim'"></span>
                </button>
            </div>
        </div>

        <!-- Modal Template Pesan WhatsApp -->
        <div
            x-cloak
            x-show="templateModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div x-show="templateModalOpen" x-transition.opacity @click="templateModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div x-show="templateModalOpen" x-transition class="relative z-10 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Edit Template Pesan WhatsApp</h3>
                    <button type="button" @click="templateModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('events.whatsapp-template.update', $event) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <p class="text-xs text-slate-500">
                        Gunakan variabel: <code class="font-mono font-semibold text-indigo-700">{nama}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{link}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{acara}</code>,
                        <code class="font-mono font-semibold text-indigo-700">{tanggal}</code>.
                    </p>

                    <div>
                        <textarea
                            name="whatsapp_template"
                            rows="7"
                            required
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >{{ old('whatsapp_template', $whatsappTemplate) }}</textarea>
                        <x-input-error :messages="$errors->get('whatsapp_template')" class="mt-1" />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="templateModalOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan Template
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Guest Modal -->
        <div
            x-cloak
            x-show="addModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div x-show="addModalOpen" x-transition.opacity @click="addModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div x-show="addModalOpen" x-transition class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-base font-bold text-slate-900">Tambah Tamu Manual</h3>
                    <button type="button" @click="addModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('events.guests.store', $event) }}" class="mt-4 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf

                    <div>
                        <x-input-label for="add-name" value="Nama Tamu" />
                        <input id="add-name" type="text" name="name" value="{{ old('name') }}" required class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="add-phone" value="Nomor WhatsApp (Opsional)" />
                        <input id="add-phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="081234567890 atau kosongkan" class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <p class="mt-1 text-[11px] text-slate-400">Jika diisi, dinormalisasi ke 628... dan dibuatkan kode akses 12 karakter.</p>
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="add-pax" value="Alokasi Pax" />
                            <input id="add-pax" type="number" name="pax_allocated" min="1" max="1000" value="{{ old('pax_allocated', 1) }}" required class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            <x-input-error :messages="$errors->get('pax_allocated')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="add-category" value="Kategori (Opsional)" />
                            <input id="add-category" type="text" name="category" value="{{ old('category') }}" placeholder="VIP / Keluarga" class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            <x-input-error :messages="$errors->get('category')" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="addModalOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="submitting" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Tamu'">Simpan Tamu</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Slide-Over Detail Guest Drawer -->
        <div
            x-cloak
            x-show="drawerOpen"
            @keydown.escape.window="closeDrawer()"
            class="fixed inset-0 z-50 overflow-hidden"
            role="dialog"
            aria-modal="true"
        >
            <div x-show="drawerOpen" x-transition.opacity @click="closeDrawer()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>

            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-8">
                <div
                    x-show="drawerOpen"
                    x-transition:enter="transform transition ease-out duration-250"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transform transition ease-in duration-200"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="pointer-events-auto flex w-screen max-w-xl flex-col bg-white shadow-2xl"
                >
                    <!-- Drawer Header -->
                    <div class="flex items-start justify-between border-b border-slate-200 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <template x-if="loadingDetail">
                                <div class="space-y-2">
                                    <div class="h-5 w-44 animate-pulse rounded bg-slate-200"></div>
                                    <div class="h-3.5 w-32 animate-pulse rounded bg-slate-100"></div>
                                </div>
                            </template>
                            <template x-if="!loadingDetail && detail">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="truncate text-lg font-bold text-slate-900" x-text="detail.guest.name"></h2>
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                                            :class="detail.guest.rsvp_status_badge"
                                            x-text="detail.guest.rsvp_status_label"
                                        ></span>
                                    </div>
                                    <p class="mt-1 font-mono text-xs text-slate-500">
                                        <span x-text="detail.guest.phone || 'Tanpa No. WA'"></span> &middot; Kode: <strong x-text="detail.guest.access_code"></strong>
                                    </p>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <template x-if="!loadingDetail && detail">
                                <a
                                    :href="detail.guest.show_url"
                                    class="hidden rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 sm:inline-block"
                                >
                                    Halaman Penuh
                                </a>
                            </template>
                            <button
                                type="button"
                                @click="closeDrawer()"
                                class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Tutup panel"
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Drawer Tabs -->
                    <div class="flex gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-2.5 sm:px-6">
                        <button
                            type="button"
                            @click="activeTab = 'info'"
                            :class="activeTab === 'info' ? 'bg-white text-indigo-700 shadow-xs ring-1 ring-slate-200' : 'text-slate-600 hover:text-slate-900'"
                            class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition"
                        >
                            Link &amp; Riwayat RSVP
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'actions'"
                            :class="activeTab === 'actions' ? 'bg-white text-indigo-700 shadow-xs ring-1 ring-slate-200' : 'text-slate-600 hover:text-slate-900'"
                            class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition"
                        >
                            Edit &amp; Override Status
                        </button>
                    </div>

                    <!-- Drawer Body -->
                    <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                        <template x-if="loadingDetail">
                            <div class="space-y-4">
                                <div class="h-24 animate-pulse rounded-2xl bg-slate-100"></div>
                                <div class="h-48 animate-pulse rounded-2xl bg-slate-100"></div>
                            </div>
                        </template>

                        <template x-if="!loadingDetail && detailError">
                            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" x-text="detailError"></div>
                        </template>

                        <template x-if="!loadingDetail && detail">
                            <div>
                                <!-- Tab 1 -->
                                <div x-show="activeTab === 'info'" class="space-y-6">
                                    <!-- Link Undangan Pribadi & Aksi Kirim -->
                                    <div class="space-y-3 rounded-2xl border border-indigo-200/80 bg-indigo-50/40 p-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-semibold text-indigo-900">Link Undangan Pribadi</p>
                                            <span
                                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1"
                                                :class="detail.guest.link_status_badge"
                                                x-text="detail.guest.link_status_label"
                                            ></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                readonly
                                                :value="detail.guest.invitation_url"
                                                class="w-full rounded-xl border-indigo-200 bg-white font-mono text-xs text-slate-700"
                                            />
                                            <button
                                                type="button"
                                                @click="copyLink(detail.guest.invitation_url, detail.guest.name)"
                                                class="shrink-0 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                            >
                                                Salin
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                :href="detail.guest.whatsapp_url"
                                                target="_blank"
                                                rel="noopener"
                                                @click="promptMarkSent(detail.guest.id, detail.guest.name, detail.guest.mark_sent_url)"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                            >
                                                Kirim via WhatsApp
                                            </a>
                                            <button
                                                type="button"
                                                @click="markSentFromDrawer()"
                                                class="inline-flex items-center rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                                            >
                                                Tandai Terkirim
                                            </button>
                                            <button
                                                type="button"
                                                @click="regenerateCode()"
                                                class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Regenerate Kode
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 text-xs">
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Alokasi Pax</span>
                                            <p class="mt-1 text-sm font-bold text-slate-900" x-text="detail.guest.pax_allocated + ' orang'"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Pax Terkonfirmasi</span>
                                            <p class="mt-1 text-sm font-bold text-slate-900" x-text="detail.guest.pax_confirmed !== null ? detail.guest.pax_confirmed + ' orang' : '-'"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Pertama Dibuka</span>
                                            <p class="mt-1 font-medium text-slate-800" x-text="detail.guest.first_opened_at || '-'"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Terakhir Dibuka</span>
                                            <p class="mt-1 font-medium text-slate-800" x-text="detail.guest.last_opened_at ? (detail.guest.last_opened_at + ' (' + detail.guest.open_count + 'x)') : 'Belum dibuka'"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Ditandai Terkirim</span>
                                            <p class="mt-1 font-medium text-slate-800" x-text="detail.guest.link_sent_at || '-'"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <span class="text-slate-500">Waktu Respons</span>
                                            <p class="mt-1 font-medium text-slate-800" x-text="detail.guest.responded_at || '-'"></p>
                                        </div>
                                    </div>

                                    <!-- RSVP Logs -->
                                    <div>
                                        <div class="mb-2 flex items-center justify-between">
                                            <h3 class="text-sm font-bold text-slate-900">Log Perubahan RSVP</h3>
                                            <span class="text-xs text-slate-400" x-text="detail.logs.length + ' catatan'"></span>
                                        </div>
                                        <template x-if="detail.logs.length === 0">
                                            <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-center text-xs text-slate-500">
                                                Belum ada riwayat perubahan RSVP.
                                            </p>
                                        </template>
                                        <div class="space-y-2" x-show="detail.logs.length > 0">
                                            <template x-for="log in detail.logs" :key="log.id">
                                                <div class="rounded-xl bg-slate-50 px-3 py-2.5 text-xs">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-semibold text-slate-800" x-text="log.user_name + ' · ' + log.source_label"></span>
                                                        <span class="text-slate-400" x-text="log.created_at"></span>
                                                    </div>
                                                    <p class="mt-1 font-medium text-indigo-700" x-text="(log.from_status_label || '-') + ' → ' + (log.to_status_label || '-')"></p>
                                                    <p class="mt-0.5 text-slate-600" x-text="log.note || '-'"></p>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab 2: Edit & Override -->
                                <div x-show="activeTab === 'actions'" class="space-y-6">
                                    <form @submit.prevent="submitEdit()" class="space-y-4 rounded-2xl border border-slate-200 p-4">
                                        <h3 class="text-sm font-bold text-slate-900">Edit Manual Data Tamu</h3>
                                        <div x-show="editError" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700" x-text="editError"></div>

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700">Nama</label>
                                            <input type="text" x-model="editForm.name" required class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </div>

                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700">No. WhatsApp (Opsional)</label>
                                                <input type="text" x-model="editForm.phone" class="mt-1 block w-full rounded-xl border-slate-200 font-mono text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700">Alokasi Pax</label>
                                                <input type="number" min="1" max="1000" x-model.number="editForm.pax_allocated" required class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700">Kategori</label>
                                            <input type="text" x-model="editForm.category" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700">Catatan Tamu</label>
                                            <textarea rows="2" x-model="editForm.guest_note" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit" :disabled="savingEdit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                                                <span x-text="savingEdit ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                            </button>
                                        </div>
                                    </form>

                                    <form @submit.prevent="submitOverride()" class="space-y-4 rounded-2xl border border-indigo-200/80 bg-indigo-50/30 p-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Override Status RSVP</h3>
                                            <p class="mt-0.5 text-xs text-slate-500">Tercatat otomatis di rsvp_logs dengan source manual.</p>
                                        </div>
                                        <div x-show="overrideError" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700" x-text="overrideError"></div>

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700">Status RSVP</label>
                                            <select x-model="overrideForm.rsvp_status" class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                @foreach ($rsvpStatuses as $status)
                                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div x-show="overrideForm.rsvp_status === 'attending'">
                                            <label class="block text-xs font-semibold text-slate-700">Pax Terkonfirmasi</label>
                                            <input type="number" min="1" :max="paxRule === 'max_allocation' ? detail.guest.pax_allocated : 1000" x-model.number="overrideForm.pax_confirmed" class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700">Catatan / Alasan</label>
                                            <textarea rows="2" x-model="overrideForm.note" placeholder="Contoh: Tamu konfirmasi langsung via telepon" class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit" :disabled="savingOverride" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                                                <span x-text="savingOverride ? 'Memproses...' : 'Terapkan Override Status'"></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function guestWorkspace({ addOpenInitial, templateOpenInitial, csrfToken, paxRule, bulkMessagesUrl }) {
            return {
                addModalOpen: addOpenInitial,
                templateModalOpen: templateOpenInitial,
                drawerOpen: false,
                loadingDetail: false,
                detail: null,
                detailError: '',
                activeTab: 'info',
                paxRule: paxRule,
                bulkMessagesUrl: bulkMessagesUrl,
                pendingMarkSentGuest: null,
                markingSent: false,
                savingEdit: false,
                editError: '',
                editForm: { name: '', phone: '', pax_allocated: 1, category: '', guest_note: '' },
                savingOverride: false,
                overrideError: '',
                overrideForm: { rsvp_status: 'pending', pax_confirmed: 1, note: '' },

                async copyLink(url, name) {
                    try {
                        await navigator.clipboard.writeText(url);
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'success', message: `Link undangan pribadi untuk ${name} berhasil disalin.` }
                        }));
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'error', message: 'Gagal menyalin link ke clipboard.' }
                        }));
                    }
                },

                async copyBulkMessages() {
                    try {
                        const res = await fetch(this.bulkMessagesUrl, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (!res.ok || !data.text) {
                            window.dispatchEvent(new CustomEvent('toast', {
                                detail: { type: 'error', message: 'Belum ada tamu untuk disalin.' }
                            }));
                            return;
                        }
                        await navigator.clipboard.writeText(data.text);
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'success', message: 'Pesan undangan semua tamu berhasil disalin ke clipboard.' }
                        }));
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('toast', {
                            detail: { type: 'error', message: 'Gagal menyalin pesan massal.' }
                        }));
                    }
                },

                promptMarkSent(id, name, markSentUrl) {
                    this.pendingMarkSentGuest = { id, name, markSentUrl };
                },

                async confirmMarkSent() {
                    if (!this.pendingMarkSentGuest) return;
                    this.markingSent = true;
                    try {
                        const res = await fetch(this.pendingMarkSentGuest.markSentUrl, {
                            method: 'PATCH',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'Gagal menandai terkirim.');
                        if (this.detail && this.detail.guest.id === this.pendingMarkSentGuest.id) {
                            this.applyDetail(data);
                        }
                        this.pendingMarkSentGuest = null;
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    } catch (err) {
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: err.message } }));
                    } finally {
                        this.markingSent = false;
                    }
                },

                async markSentFromDrawer() {
                    if (!this.detail) return;
                    const res = await fetch(this.detail.guest.mark_sent_url, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    const data = await res.json();
                    if (res.ok) {
                        this.applyDetail(data);
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    }
                },

                async regenerateCode() {
                    if (!this.detail) return;
                    const res = await fetch(this.detail.guest.regenerate_url, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    const data = await res.json();
                    if (res.ok) {
                        this.applyDetail(data);
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    }
                },

                async openDrawer(url) {
                    this.drawerOpen = true;
                    this.loadingDetail = true;
                    this.detail = null;
                    this.detailError = '';
                    this.activeTab = 'info';

                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error('Gagal memuat detail tamu.');
                        const data = await res.json();
                        this.applyDetail(data);
                    } catch (err) {
                        this.detailError = err.message;
                    } finally {
                        this.loadingDetail = false;
                    }
                },

                closeDrawer() {
                    this.drawerOpen = false;
                },

                applyDetail(data) {
                    this.detail = data;
                    this.editForm = {
                        name: data.guest.name || '',
                        phone: data.guest.phone || '',
                        pax_allocated: data.guest.pax_allocated || 1,
                        category: data.guest.category || '',
                        guest_note: data.guest.guest_note || '',
                    };
                    this.overrideForm = {
                        rsvp_status: data.guest.rsvp_status || 'pending',
                        pax_confirmed: data.guest.pax_confirmed ?? data.guest.pax_allocated ?? 1,
                        note: '',
                    };
                },

                async submitEdit() {
                    if (!this.detail) return;
                    this.savingEdit = true;
                    this.editError = '';

                    try {
                        const res = await fetch(this.detail.guest.update_url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify(this.editForm),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            const firstError = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Gagal menyimpan data.');
                            throw new Error(firstError);
                        }
                        this.applyDetail(data);
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    } catch (err) {
                        this.editError = err.message;
                    } finally {
                        this.savingEdit = false;
                    }
                },

                async submitOverride() {
                    if (!this.detail) return;
                    this.savingOverride = true;
                    this.overrideError = '';

                    try {
                        const res = await fetch(this.detail.guest.override_url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                rsvp_status: this.overrideForm.rsvp_status,
                                pax_confirmed: this.overrideForm.rsvp_status === 'attending' ? this.overrideForm.pax_confirmed : null,
                                note: this.overrideForm.note,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            const firstError = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Gagal mengubah status.');
                            throw new Error(firstError);
                        }
                        this.applyDetail(data);
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    } catch (err) {
                        this.overrideError = err.message;
                    } finally {
                        this.savingOverride = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>
