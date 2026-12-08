@php
    $isEdit = isset($event);
    $initialName = old('name', $isEdit ? $event->name : '');
    $initialSlug = old('slug', $isEdit ? $event->slug : '');
@endphp

<div
    x-data="{
        name: @js($initialName),
        slug: @js($initialSlug),
        slugTouched: @js($isEdit || old('slug') !== null),
        invMode: @js(old('invitation_mode', $isEdit ? $event->invitationModeValue() : 'standard')),
        submitting: false,
        updateSlug() {
            if (!this.slugTouched) {
                this.slug = this.name
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            }
        }
    }"
>
    <form
        method="POST"
        action="{{ $isEdit ? route('events.update', $event) : route('events.store') }}"
        @submit="submitting = true"
        class="space-y-5"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        @if (! $isEdit && auth()->user()->isSuperAdmin())
            @if ($organizations->count() > 1)
                <div>
                    <x-input-label for="organization_id" value="Organisasi EO" />
                    <select
                        id="organization_id"
                        name="organization_id"
                        required
                        class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">-- Pilih EO --</option>
                        @foreach ($organizations as $org)
                            <option value="{{ $org->id }}" @selected((int) old('organization_id', session('active_organization_id')) === $org->id)>
                                {{ $org->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('organization_id')" class="mt-1.5" />
                </div>
            @elseif ($organizations->isNotEmpty())
                <input type="hidden" name="organization_id" value="{{ $organizations->first()->id }}" />
            @endif
        @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="name" value="Nama Event" />
                <input
                    id="name"
                    type="text"
                    name="name"
                    x-model="name"
                    @input="updateSlug()"
                    required
                    placeholder="Contoh: Pernikahan Raka & Nadia"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="slug" value="Slug URL Undangan" />
                <input
                    id="slug"
                    type="text"
                    name="slug"
                    x-model="slug"
                    @input="slugTouched = true"
                    required
                    placeholder="pernikahan-raka-nadia"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 font-mono text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <p class="mt-1 text-xs text-slate-400">Harus unik dalam organisasi EO Anda.</p>
                <x-input-error :messages="$errors->get('slug')" class="mt-1.5" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <x-input-label for="groom_name" value="Nama Mempelai Pria (Opsional)" />
                <input
                    id="groom_name"
                    type="text"
                    name="groom_name"
                    value="{{ old('groom_name', $isEdit ? $event->groom_name : '') }}"
                    placeholder="Raka Pratama Putra"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('groom_name')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="bride_name" value="Nama Mempelai Wanita (Opsional)" />
                <input
                    id="bride_name"
                    type="text"
                    name="bride_name"
                    value="{{ old('bride_name', $isEdit ? $event->bride_name : '') }}"
                    placeholder="Nadia Kusuma Dewi"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('bride_name')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="couple_title" value="Judul Pasangan (Opsional)" />
                <input
                    id="couple_title"
                    type="text"
                    name="couple_title"
                    value="{{ old('couple_title', $isEdit ? $event->couple_title : '') }}"
                    placeholder="Raka & Nadia"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('couple_title')" class="mt-1.5" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="event_date" value="Tanggal & Jam Utama Acara" />
                <input
                    id="event_date"
                    type="datetime-local"
                    name="event_date"
                    value="{{ old('event_date', $isEdit ? $event->event_date?->format('Y-m-d\TH:i') : '') }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('event_date')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="rsvp_deadline" value="Batas Waktu RSVP (Opsional)" />
                <input
                    id="rsvp_deadline"
                    type="datetime-local"
                    name="rsvp_deadline"
                    value="{{ old('rsvp_deadline', $isEdit ? $event->rsvp_deadline?->format('Y-m-d\TH:i') : '') }}"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('rsvp_deadline')" class="mt-1.5" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="ceremony_date" value="Jadwal Akad / Pemberkatan (Opsional)" />
                <input
                    id="ceremony_date"
                    type="datetime-local"
                    name="ceremony_date"
                    value="{{ old('ceremony_date', $isEdit ? $event->ceremony_date?->format('Y-m-d\TH:i') : '') }}"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('ceremony_date')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="reception_date" value="Jadwal Resepsi (Opsional)" />
                <input
                    id="reception_date"
                    type="datetime-local"
                    name="reception_date"
                    value="{{ old('reception_date', $isEdit ? $event->reception_date?->format('Y-m-d\TH:i') : '') }}"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('reception_date')" class="mt-1.5" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="venue" value="Nama Lokasi / Venue (Opsional)" />
                <input
                    id="venue"
                    type="text"
                    name="venue"
                    value="{{ old('venue', $isEdit ? $event->venue : '') }}"
                    placeholder="Contoh: Balai Kartini, Jakarta Selatan"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('venue')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="maps_url" value="Link Google Maps (Opsional)" />
                <input
                    id="maps_url"
                    type="url"
                    name="maps_url"
                    value="{{ old('maps_url', $isEdit ? $event->maps_url : '') }}"
                    placeholder="https://maps.google.com/?q=..."
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <x-input-error :messages="$errors->get('maps_url')" class="mt-1.5" />
            </div>
        </div>

        <div>
            <x-input-label for="venue_address" value="Alamat Lengkap Lokasi (Opsional)" />
            <textarea
                id="venue_address"
                name="venue_address"
                rows="2"
                placeholder="Jl. Jend. Gatot Subroto Kav. 37, Kuningan Timur, Jakarta Selatan"
                class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
            >{{ old('venue_address', $isEdit ? $event->venue_address : '') }}</textarea>
            <x-input-error :messages="$errors->get('venue_address')" class="mt-1.5" />
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div x-show="invMode === 'standard'">
                <x-input-label for="theme_id" value="Tema Undangan (CSS Design Tokens)" />
                <select
                    id="theme_id"
                    name="theme_id"
                    class="mt-1.5 block w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">-- Bawaan Sistem --</option>
                    @foreach ($themes as $theme)
                        <option value="{{ $theme->id }}" @selected((int) old('theme_id', $isEdit ? $event->theme_id : 0) === $theme->id)>
                            {{ $theme->name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-400">Warna &amp; tipografi bisa dikustomisasi per event tanpa build ulang.</p>
                <x-input-error :messages="$errors->get('theme_id')" class="mt-1.5" />
            </div>

            <div x-cloak x-show="invMode === 'animated'" class="rounded-xl border border-indigo-100 bg-indigo-50/40 px-4 py-3 text-xs text-slate-600">
                <strong class="block text-indigo-950">Warna &amp; Font Mengikuti Template Animasi</strong>
                Pengaturan Slide Show &amp; Efek Keluar Tulisan dapat diatur di <em>Editor Konten &rarr; Tab Tema &amp; Animasi</em> setelah event disimpan.
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm font-medium text-slate-700">
                    <input
                        type="checkbox"
                        name="is_published"
                        value="1"
                        @checked(old('is_published', $isEdit ? $event->is_published : false))
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    <span>Publikasikan halaman undangan</span>
                </label>
            </div>
        </div>

        <div class="space-y-4">
            <div>
                <x-input-label value="Jenis Undangan (Standard vs Animasi)" />
                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($invitationModes ?? \App\Enums\InvitationMode::cases() as $mode)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50">
                            <input
                                type="radio"
                                name="invitation_mode"
                                value="{{ $mode->value }}"
                                x-model="invMode"
                                @checked(old('invitation_mode', $isEdit ? $event->invitationModeValue() : 'standard') === $mode->value)
                                class="mt-0.5 text-indigo-600 focus:ring-indigo-500"
                            />
                            <div class="min-w-0">
                                <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                    <span>{{ $mode->label() }}</span>
                                    @if ($mode->value === 'animated')
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-800">Premium FX</span>
                                    @endif
                                </span>
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    {{ $mode->description() }}
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('invitation_mode')" class="mt-1.5" />
            </div>

            <div x-cloak x-show="invMode === 'animated'" class="rounded-2xl border border-indigo-100 bg-indigo-50/30 p-4">
                <x-input-label value="Pilihan Template Animasi" />
                <p class="mt-0.5 text-xs text-slate-500">Pilih gaya ilustrasi, bingkai foto, dan koreografi animasi untuk undangan ini.</p>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($animationTemplates ?? \App\Enums\AnimationTemplate::cases() as $tpl)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/60">
                            <input
                                type="radio"
                                name="animation_template"
                                value="{{ $tpl->value }}"
                                @checked(old('animation_template', $isEdit ? $event->animationTemplateValue() : 'vintage-garden') === $tpl->value)
                                class="mt-0.5 text-indigo-600 focus:ring-indigo-500"
                            />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-900">{{ $tpl->label() }}</span>
                                    <div class="flex -space-x-1">
                                        @foreach ($tpl->swatchColors() as $sw)
                                            <span class="h-3.5 w-3.5 rounded-full border border-white shadow-2xs" style="background: {{ $sw }}"></span>
                                        @endforeach
                                    </div>
                                </div>
                                <span class="mt-0.5 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $tpl->badge() }}</span>
                                <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">{{ $tpl->description() }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('animation_template')" class="mt-1.5" />
            </div>
        </div>

        <div>
            <x-input-label value="Aturan Jumlah Pax" />
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($paxRules as $rule)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50">
                        <input
                            type="radio"
                            name="pax_rule"
                            value="{{ $rule->value }}"
                            @checked(old('pax_rule', $isEdit ? $event->pax_rule->value : 'max_allocation') === $rule->value)
                            class="mt-0.5 text-indigo-600 focus:ring-indigo-500"
                        />
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">{{ $rule->label() }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                {{ $rule->value === 'max_allocation'
                                    ? 'Tamu hanya dapat konfirmasi maksimal sejumlah pax yang dialokasikan.'
                                    : 'Tamu dapat mengisi jumlah pax bebas tanpa batas alokasi.' }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('pax_rule')" class="mt-1.5" />
        </div>

        <!-- Kustomisasi Token Tema CSS Variables per Event (Hanya Mode Standard) -->
        <div x-show="invMode === 'standard'" x-data="{ openTokens: false }" class="rounded-xl border border-slate-200/80 bg-slate-50/70">
            <button
                type="button"
                @click="openTokens = !openTokens"
                class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-800"
            >
                <span>Kustomisasi Warna &amp; Font Tema (Opsional)</span>
                <svg :class="openTokens ? 'rotate-180' : ''" class="h-4 w-4 text-slate-500 transition" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            <div x-cloak x-show="openTokens" class="space-y-3 border-t border-slate-200/70 p-4">
                <p class="text-xs text-slate-500">
                    Kosongkan untuk memakai token bawaan tema. Nilai dipakai langsung sebagai CSS variables di halaman undangan.
                </p>

                @php
                    $tokenFields = [
                        '--color-bg' => 'Warna Latar (--color-bg)',
                        '--color-primary' => 'Warna Utama (--color-primary)',
                        '--color-accent' => 'Warna Aksen (--color-accent)',
                        '--color-text' => 'Warna Teks (--color-text)',
                        '--font-heading' => 'Font Judul (--font-heading)',
                        '--font-body' => 'Font Isi (--font-body)',
                    ];
                    $baseTokens = \App\Models\Theme::baseDesignTokens();
                @endphp

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($tokenFields as $tokenKey => $label)
                        <div>
                            <label for="theme_tokens_{{ $loop->index }}" class="block text-xs font-medium text-slate-700">{{ $label }}</label>
                            <input
                                id="theme_tokens_{{ $loop->index }}"
                                type="text"
                                name="theme_tokens[{{ $tokenKey }}]"
                                value="{{ old("theme_tokens.{$tokenKey}", $isEdit ? ($event->theme_tokens[$tokenKey] ?? '') : '') }}"
                                placeholder="{{ $baseTokens[$tokenKey] ?? '' }}"
                                class="mt-1 block w-full rounded-xl border-slate-200 bg-white font-mono text-xs focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a
                href="{{ $isEdit ? route('events.show', $event) : route('events.index') }}"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
                Batal
            </a>
            <button
                type="submit"
                :disabled="submitting"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:opacity-60"
            >
                <svg x-cloak x-show="submitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : '{{ $isEdit ? 'Simpan Perubahan' : 'Buat Event' }}'">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buat Event' }}
                </span>
            </button>
        </div>
    </form>
</div>
