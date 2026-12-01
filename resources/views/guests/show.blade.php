<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Detail Tamu</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'guests'])

    <div class="mb-4">
        <a href="{{ route('events.guests.index', $event) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
            &larr; Kembali ke Daftar Tamu
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Info + Wishes -->
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $guest->name }}</h2>
                        <p class="mt-1 font-mono text-sm text-slate-500">
                            {{ $guest->phone ?: 'Tanpa No. WA' }} &middot; Kode Akses: <strong class="text-slate-800">{{ $guest->access_code }}</strong>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $guest->rsvp_status->badgeClasses() }}">
                            {{ $guest->rsvp_status->label() }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $guest->linkStatusBadgeClasses() }}">
                            {{ $guest->linkStatusLabel() }}
                            @if ($guest->open_count > 0)
                                ({{ $guest->open_count }}x)
                            @endif
                        </span>
                    </div>
                </div>

                <!-- Link Undangan Pribadi & WhatsApp -->
                <div class="mt-4 space-y-3 rounded-xl border border-indigo-200/80 bg-indigo-50/40 p-4" x-data>
                    <p class="text-xs font-semibold text-indigo-900">Link Undangan Pribadi</p>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            readonly
                            value="{{ $guest->invitationUrl() }}"
                            class="w-full rounded-xl border-indigo-200 bg-white font-mono text-xs text-slate-700"
                        />
                        <button
                            type="button"
                            @click="navigator.clipboard.writeText(@js($guest->invitationUrl())); window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Link undangan berhasil disalin.' } }))"
                            class="shrink-0 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                        >
                            Salin
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ $guest->whatsappShareUrl($event) }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                        >
                            Kirim via WhatsApp
                        </a>

                        <form method="POST" action="{{ route('events.guests.mark-sent', [$event, $guest]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                                Tandai Terkirim
                            </button>
                        </form>

                        <form method="POST" action="{{ route('events.guests.regenerate-code', [$event, $guest]) }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Regenerate Kode
                            </button>
                        </form>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Alokasi Pax</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ $guest->pax_allocated }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Pax Terkonfirmasi</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ $guest->pax_confirmed ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Kategori</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $guest->category ?: '-' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Pertama Dibuka</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ ($guest->first_opened_at ?? $guest->opened_at)?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Terakhir Dibuka</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $guest->last_opened_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Waktu Respons</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $guest->responded_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Ucapan & Doa dari Tamu -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <h3 class="text-base font-bold text-slate-900">Ucapan &amp; Doa Tamu</h3>

                @if ($guest->wishes->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center">
                        <p class="text-sm font-medium text-slate-600">Tamu belum mengirim ucapan.</p>
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($guest->wishes as $wish)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm">
                                <div class="flex items-center justify-between text-xs text-slate-400">
                                    <span class="font-semibold text-slate-800">{{ $wish->sender_name }}</span>
                                    <span>{{ $wish->created_at?->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <p class="mt-2 leading-relaxed text-slate-700">{{ $wish->message }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Edit & Override Column -->
        <div class="space-y-6">
            <form method="POST" action="{{ route('events.guests.update', [$event, $guest]) }}" class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                @csrf
                @method('PATCH')

                <h3 class="text-base font-bold text-slate-900">Edit Manual Tamu</h3>

                <div>
                    <x-input-label for="edit-name" value="Nama" />
                    <input id="edit-name" type="text" name="name" value="{{ old('name', $guest->name) }}" required class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="edit-phone" value="Nomor WhatsApp (Opsional)" />
                    <input id="edit-phone" type="text" name="phone" value="{{ old('phone', $guest->phone) }}" class="mt-1 block w-full rounded-xl border-slate-200 font-mono text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="edit-pax" value="Alokasi Pax" />
                        <input id="edit-pax" type="number" name="pax_allocated" min="1" max="1000" value="{{ old('pax_allocated', $guest->pax_allocated) }}" required class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <x-input-label for="edit-category" value="Kategori" />
                        <input id="edit-category" type="text" name="category" value="{{ old('category', $guest->category) }}" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                </div>

                <div>
                    <x-input-label for="edit-note" value="Catatan Tamu" />
                    <textarea id="edit-note" name="guest_note" rows="2" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('guest_note', $guest->guest_note) }}</textarea>
                </div>

                <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Perubahan
                </button>
            </form>

            <!-- Override Status -->
            <form
                method="POST"
                action="{{ route('events.guests.override-status', [$event, $guest]) }}"
                x-data="{ status: '{{ old('rsvp_status', $guest->rsvp_status->value) }}' }"
                class="space-y-4 rounded-2xl border border-indigo-200 bg-indigo-50/30 p-5 shadow-xs"
            >
                @csrf
                @method('PATCH')

                <div>
                    <h3 class="text-base font-bold text-slate-900">Override Status RSVP</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perubahan tercatat otomatis di log RSVP (source: manual).</p>
                </div>

                <div>
                    <x-input-label for="override-status" value="Status RSVP" />
                    <select id="override-status" name="rsvp_status" x-model="status" class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($rsvpStatuses as $statusOption)
                            <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="status === 'attending'">
                    <x-input-label for="override-pax" value="Pax Terkonfirmasi" />
                    <input
                        id="override-pax"
                        type="number"
                        name="pax_confirmed"
                        min="1"
                        max="{{ $event->pax_rule->value === 'max_allocation' ? $guest->pax_allocated : 1000 }}"
                        value="{{ old('pax_confirmed', $guest->pax_confirmed ?? $guest->pax_allocated) }}"
                        class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <x-input-error :messages="$errors->get('pax_confirmed')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="override-note" value="Catatan / Alasan Override" />
                    <textarea id="override-note" name="note" rows="2" class="mt-1 block w-full rounded-xl border-slate-200 bg-white text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>
                </div>

                <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Terapkan Override Status
                </button>
            </form>

            <!-- RSVP Audit Log -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Log Perubahan RSVP</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($guest->rsvpLogs as $log)
                        <div class="rounded-xl bg-slate-50 px-3 py-2 text-xs">
                            <div class="flex justify-between">
                                <span class="font-semibold text-slate-800">{{ $log->user?->name ?? 'Tamu' }} &middot; {{ $log->source->label() }}</span>
                                <span class="text-slate-400">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-1 font-medium text-indigo-700">
                                {{ $log->from_rsvp_status?->label() ?? '-' }} &rarr; {{ $log->to_rsvp_status?->label() ?? '-' }}
                            </p>
                            @if ($log->note)
                                <p class="mt-1 text-slate-600">{{ $log->note }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada log perubahan RSVP.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
