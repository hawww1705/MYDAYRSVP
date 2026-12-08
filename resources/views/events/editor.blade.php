<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Editor Konten, Media &amp; Tema</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'editor'])

    <div
        x-data="eventEditor({
            initialPanel: @js($activePanel),
            contentData: @js($content),
            sectionsData: @js($sections),
            initialThemeId: @js($event->theme_id),
            initialInvitationMode: @js($event->invitationModeValue()),
            initialAnimationTemplate: @js($event->animationTemplateValue()),
            initialAnimationSettings: @js($animationSettings),
            animationTemplatesList: @js($animationTemplates),
            initialTokens: @js($resolvedTokens),
            themesList: @js($themes->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'tokens' => $t->default_tokens, 'is_preset' => $t->is_preset])->values()),
            reorderUrl: @js(route('events.media.reorder', $event)),
            saveOrgThemeUrl: @js(route('themes.store')),
            csrfToken: '{{ csrf_token() }}'
        })"
        class="space-y-6"
    >
        <!-- Sub-Navigation Tabs -->
        <div class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white p-2 shadow-xs">
            @foreach ([
                'content' => 'Konten & Section',
                'media' => 'Foto, Video Latar & Galeri',
                'music' => 'Musik Latar (MP3)',
                'gift' => 'Hadiah & QRIS',
                'theme' => 'Tema, Warna & Pratinjau Mobile',
            ] as $tabKey => $tabLabel)
                <button
                    type="button"
                    @click="panel = '{{ $tabKey }}'"
                    :class="panel === '{{ $tabKey }}' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="shrink-0 rounded-xl px-4 py-2 text-xs font-semibold transition"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        <!-- PANEL 1: KONTEN, SESI, CERITA, REKENING, TOGGLE & URUTAN SECTION -->
        <div x-show="panel === 'content' || panel === 'gift'" class="space-y-6">
            <form method="POST" action="{{ route('events.editor.content', $event) }}" class="space-y-6">
                @csrf
                @method('PATCH')
                <input type="hidden" name="panel" :value="panel" />

                <!-- Konten Pasangan, Kutipan & Penutup -->
                <div x-show="panel === 'content'" class="space-y-6">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <h2 class="text-base font-bold text-slate-900">Data Pasangan, Monogram &amp; Kutipan</h2>
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <x-input-label for="couple_title" value="Judul Pasangan" />
                                <input id="couple_title" type="text" name="couple_title" value="{{ old('couple_title', $content['couple_title']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="monogram" value="Monogram Inisial" />
                                <input id="monogram" type="text" name="monogram" value="{{ old('monogram', $content['monogram']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="hashtag" value="Hashtag Acara" />
                                <input id="hashtag" type="text" name="hashtag" value="{{ old('hashtag', $content['hashtag']) }}" placeholder="#RakaNadia2026" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="quote" value="Ayat / Kutipan" />
                                <textarea id="quote" name="quote" rows="3" class="mt-1 w-full rounded-xl border-slate-200 text-sm">{{ old('quote', $content['quote']) }}</textarea>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <x-input-label for="quote_source" value="Sumber Kutipan" />
                                    <input id="quote_source" type="text" name="quote_source" value="{{ old('quote_source', $content['quote_source']) }}" placeholder="QS. Ar-Rum: 21" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                                </div>
                                <div>
                                    <x-input-label for="closing_text" value="Teks Penutup" />
                                    <textarea id="closing_text" name="closing_text" rows="2" class="mt-1 w-full rounded-xl border-slate-200 text-sm">{{ old('closing_text', $content['closing_text']) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mempelai Pria & Wanita -->
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                            <h3 class="text-base font-bold text-slate-900">Profil Mempelai Pria</h3>
                            <div>
                                <x-input-label for="groom_name" value="Nama Panggilan" />
                                <input id="groom_name" type="text" name="groom_name" value="{{ old('groom_name', $event->groom_name) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="groom_full_name" value="Nama Lengkap &amp; Gelar" />
                                <input id="groom_full_name" type="text" name="groom_full_name" value="{{ old('groom_full_name', $content['groom_full_name']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="groom_parents" value="Keterangan Orang Tua" />
                                <input id="groom_parents" type="text" name="groom_parents" value="{{ old('groom_parents', $content['groom_parents']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="groom_instagram" value="Username Instagram (tanpa @)" />
                                <input id="groom_instagram" type="text" name="groom_instagram" value="{{ old('groom_instagram', $content['groom_instagram']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                            <h3 class="text-base font-bold text-slate-900">Profil Mempelai Wanita</h3>
                            <div>
                                <x-input-label for="bride_name" value="Nama Panggilan" />
                                <input id="bride_name" type="text" name="bride_name" value="{{ old('bride_name', $event->bride_name) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="bride_full_name" value="Nama Lengkap &amp; Gelar" />
                                <input id="bride_full_name" type="text" name="bride_full_name" value="{{ old('bride_full_name', $content['bride_full_name']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="bride_parents" value="Keterangan Orang Tua" />
                                <input id="bride_parents" type="text" name="bride_parents" value="{{ old('bride_parents', $content['bride_parents']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                            <div>
                                <x-input-label for="bride_instagram" value="Username Instagram (tanpa @)" />
                                <input id="bride_instagram" type="text" name="bride_instagram" value="{{ old('bride_instagram', $content['bride_instagram']) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                            </div>
                        </div>
                    </div>

                    <!-- Rangkaian Sesi Acara -->
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Daftar Sesi Acara</h3>
                                <p class="text-xs text-slate-500">Tambahkan sesi seperti Akad Nikah, Pemberkatan, atau Resepsi.</p>
                            </div>
                            <button type="button" @click="addSession()" class="rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                + Tambah Sesi
                            </button>
                        </div>

                        <div class="mt-4 space-y-4">
                            <template x-for="(session, idx) in sessions" :key="idx">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                                    <div class="mb-3 flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-700" x-text="'Sesi #' + (idx + 1)"></span>
                                        <button type="button" @click="sessions.splice(idx, 1)" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                        <input type="text" :name="`sessions[${idx}][title]`" x-model="session.title" placeholder="Judul Sesi (mis. Akad Nikah)" class="rounded-xl border-slate-200 text-xs sm:col-span-2" required />
                                        <input type="date" :name="`sessions[${idx}][date]`" x-model="session.date" class="rounded-xl border-slate-200 text-xs" />
                                        <div class="flex gap-2">
                                            <input type="time" :name="`sessions[${idx}][start_time]`" x-model="session.start_time" class="w-full rounded-xl border-slate-200 text-xs" />
                                            <input type="time" :name="`sessions[${idx}][end_time]`" x-model="session.end_time" class="w-full rounded-xl border-slate-200 text-xs" />
                                        </div>
                                        <input type="text" :name="`sessions[${idx}][venue]`" x-model="session.venue" placeholder="Nama Venue" class="rounded-xl border-slate-200 text-xs sm:col-span-2" />
                                        <input type="url" :name="`sessions[${idx}][maps_url]`" x-model="session.maps_url" placeholder="Link Google Maps" class="rounded-xl border-slate-200 text-xs sm:col-span-2" />
                                        <input type="text" :name="`sessions[${idx}][address]`" x-model="session.address" placeholder="Alamat lengkap venue" class="rounded-xl border-slate-200 text-xs sm:col-span-4" />
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Cerita Cinta -->
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Kisah Cinta (Story Timeline)</h3>
                                <p class="text-xs text-slate-500">Tampil di atas galeri foto.</p>
                            </div>
                            <button type="button" @click="addStory()" class="rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                + Tambah Cerita
                            </button>
                        </div>
                        <div class="mt-4 space-y-3">
                            <template x-for="(story, idx) in stories" :key="idx">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                                    <div class="mb-2 flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-700" x-text="'Momen #' + (idx + 1)"></span>
                                        <button type="button" @click="stories.splice(idx, 1)" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <input type="text" :name="`stories[${idx}][title]`" x-model="story.title" placeholder="Judul Momen" class="rounded-xl border-slate-200 text-xs sm:col-span-2" required />
                                        <input type="text" :name="`stories[${idx}][date]`" x-model="story.date" placeholder="Misal: Okt 2021" class="rounded-xl border-slate-200 text-xs" />
                                        <textarea :name="`stories[${idx}][description]`" x-model="story.description" rows="2" placeholder="Cerita singkat..." class="rounded-xl border-slate-200 text-xs sm:col-span-3"></textarea>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Urutan & Toggle Section + Pengaturan Publik -->
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <h3 class="text-base font-bold text-slate-900">Urutan &amp; Toggle Section</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Atur urutan section undangan dan aktif/nonaktifkan bagian tertentu.</p>
                            <div class="mt-4 space-y-2">
                                <template x-for="(sec, idx) in sections" :key="sec.key">
                                    <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5">
                                        <input type="hidden" :name="`sections[${idx}][key]`" :value="sec.key" />
                                        <label class="flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-slate-800">
                                            <input type="checkbox" :name="`sections[${idx}][enabled]`" value="1" x-model="sec.enabled" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                            <span x-text="sec.label"></span>
                                        </label>
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="moveSection(idx, -1)" :disabled="idx === 0" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs disabled:opacity-30">&uarr;</button>
                                            <button type="button" @click="moveSection(idx, 1)" :disabled="idx === sections.length - 1" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs disabled:opacity-30">&darr;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <h3 class="text-base font-bold text-slate-900">Pengaturan Undangan &amp; Template WA</h3>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-xs font-medium text-slate-700">
                                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $event->is_published)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Publikasikan undangan publik (`/i/{{ $event->slug }}`)</span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-xs font-medium text-slate-700">
                                <input type="checkbox" name="allow_rsvp_without_code" value="1" @checked(old('allow_rsvp_without_code', $event->allow_rsvp_without_code)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Izinkan RSVP dari tamu tanpa kode akses (link umum)</span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-xs font-medium text-slate-700">
                                <input type="checkbox" name="wish_moderation" value="1" @checked(old('wish_moderation', $event->wish_moderation)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Aktifkan moderasi ucapan (tampilkan hanya yang disetujui)</span>
                            </label>

                            <div>
                                <x-input-label for="whatsapp_template" value="Template Pesan Kirim via WhatsApp" />
                                <textarea id="whatsapp_template" name="whatsapp_template" rows="5" class="mt-1 w-full rounded-xl border-slate-200 text-xs">{{ old('whatsapp_template', $content['whatsapp_template']) }}</textarea>
                                <p class="mt-1 text-[11px] text-slate-400">Variabel: {nama}, {link}, {acara}, {tanggal}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rekening Bank Hadiah (juga muncul di panel gift) -->
                <div x-show="panel === 'gift' || panel === 'content'" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Kartu Rekening Hadiah</h3>
                            <p class="text-xs text-slate-500">Daftar nomor rekening yang dapat disalin langsung oleh tamu.</p>
                        </div>
                        <button type="button" @click="addBank()" class="rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                            + Tambah Rekening
                        </button>
                    </div>
                    <div class="mt-4 space-y-3">
                        <template x-for="(acc, idx) in bankAccounts" :key="idx">
                            <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-4">
                                <input type="text" :name="`bank_accounts[${idx}][bank]`" x-model="acc.bank" placeholder="Nama Bank (BCA/Mandiri)" class="rounded-xl border-slate-200 text-xs" required />
                                <input type="text" :name="`bank_accounts[${idx}][account_number]`" x-model="acc.account_number" placeholder="Nomor Rekening" class="rounded-xl border-slate-200 font-mono text-xs" required />
                                <input type="text" :name="`bank_accounts[${idx}][account_name]`" x-model="acc.account_name" placeholder="Atas Nama" class="rounded-xl border-slate-200 text-xs" />
                                <div class="flex items-center justify-end">
                                    <button type="button" @click="bankAccounts.splice(idx, 1)" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700">
                        Simpan Semua Konten &amp; Section
                    </button>
                </div>
            </form>

            <!-- Upload QRIS terpisah pada panel Gift -->
            <div x-show="panel === 'gift'" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                <h3 class="text-base font-bold text-slate-900">Gambar QRIS Hadiah (Opsional)</h3>
                @if ($errors->has('file'))
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                        {{ $errors->first('file') }}
                    </div>
                @endif
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    @if ($mediaGrouped['qris'])
                        <div class="flex items-center gap-4">
                            <img src="{{ $mediaGrouped['qris']->thumbnailUrl() }}" alt="QRIS" class="h-32 w-32 rounded-xl border border-slate-200 object-contain" />
                            <form method="POST" action="{{ route('events.media.destroy', [$event, $mediaGrouped['qris']]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus QRIS</button>
                            </form>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('events.media.store', $event) }}" enctype="multipart/form-data" @submit.prevent="submitImageUpload($event)" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="hidden" name="collection" value="qris" />
                        <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp" required class="text-xs text-slate-600" />
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">Unggah QRIS (WebP)</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- PANEL 2: MEDIA & GALERI (Drag-and-Drop Reorder + WebP Optimization + Section Background) -->
        <div x-show="panel === 'media'" class="space-y-6">
            @if ($errors->has('file'))
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first('file') }}
                </div>
            @endif

            <!-- Foto Utama: Cover, Mempelai Pria, Mempelai Wanita -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ([
                    'cover' => ['label' => 'Foto / Video Sampul (Cover)', 'item' => $mediaGrouped['cover'], 'acceptVideo' => true],
                    'groom' => ['label' => 'Foto Mempelai Pria', 'item' => $mediaGrouped['groom'], 'acceptVideo' => false],
                    'bride' => ['label' => 'Foto Mempelai Wanita', 'item' => $mediaGrouped['bride'], 'acceptVideo' => false],
                ] as $colKey => $slot)
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $slot['label'] }}</h3>
                            @if ($slot['acceptVideo'])
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Foto / Video</span>
                            @endif
                        </div>
                        @if ($slot['item'])
                            @if ($slot['item']->isVideo())
                                <video autoplay muted loop playsinline controls class="h-44 w-full rounded-xl bg-black object-cover">
                                    <source src="{{ $slot['item']->url() }}" type="{{ $slot['item']->mime_type ?: 'video/mp4' }}" />
                                </video>
                            @else
                                <img src="{{ $slot['item']->thumbnailUrl() }}" alt="{{ $slot['label'] }}" class="h-44 w-full rounded-xl object-cover" />
                            @endif
                        @else
                            <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">
                                Belum ada media
                            </div>
                        @endif
                        <form method="POST" action="{{ route('events.media.store', $event) }}" enctype="multipart/form-data" @submit.prevent="submitImageUpload($event)" class="space-y-2">
                            @csrf
                            <input type="hidden" name="collection" value="{{ $colKey }}" />
                            <input type="file" name="file" accept="{{ $slot['acceptVideo'] ? '.jpg,.jpeg,.png,.webp,.mp4,.webm' : '.jpg,.jpeg,.png,.webp' }}" required class="block w-full text-xs text-slate-600" />
                            <button type="submit" class="w-full rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                                {{ $slot['acceptVideo'] ? 'Unggah Gambar / Video' : 'Unggah & Kompres WebP' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <!-- Galeri Foto dengan Drag-and-Drop Reorder -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Galeri Foto (Seret untuk Urutkan)</h3>
                        <p class="text-xs text-slate-500">Foto kamera berukuran besar otomatis diperkecil di browser lalu dikonversi ke WebP responsif. Gambar SVG ditolak demi keamanan.</p>
                    </div>
                    <form method="POST" action="{{ route('events.media.store', $event) }}" enctype="multipart/form-data" @submit.prevent="submitImageUpload($event)" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="collection" value="gallery" />
                        <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp" required class="text-xs text-slate-600" />
                        <input type="text" name="caption" placeholder="Caption (opsional)" class="rounded-xl border-slate-200 text-xs" />
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                            Tambah ke Galeri
                        </button>
                    </form>
                </div>

                @if ($mediaGrouped['gallery']->isEmpty())
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 py-10 text-center text-xs text-slate-500">
                        Belum ada foto di galeri event ini.
                    </div>
                @else
                    <div id="gallery-sortable" class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($mediaGrouped['gallery'] as $item)
                            <div
                                draggable="true"
                                data-media-id="{{ $item->id }}"
                                @dragstart="dragStart($event)"
                                @dragover.prevent
                                @drop="dragDrop($event)"
                                class="cursor-move rounded-2xl border border-slate-200 bg-slate-50 p-2.5 transition hover:border-indigo-300"
                            >
                                <img src="{{ $item->thumbnailUrl() }}" alt="{{ $item->caption ?? 'Galeri' }}" class="h-36 w-full rounded-xl object-cover" />
                                <p class="mt-2 truncate text-xs font-medium text-slate-700">{{ $item->caption ?: 'Tanpa caption' }}</p>
                                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                                    <span>Seret ubah urutan</span>
                                    <form method="POST" action="{{ route('events.media.destroy', [$event, $item]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Gambar / Video Latar Per Section (Terpisah dari Tema) -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Latar Belakang Section (Gambar / Video MP4 &amp; WebM)</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Pasang foto (WebP) atau video latar (MP4/WebM maks. 30 MB, autoplay tanpa suara &amp; loop) per section. Mengganti tema tidak menghapus latar section.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('events.media.store', $event) }}" enctype="multipart/form-data" @submit.prevent="submitImageUpload($event)" class="mt-4 flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="hidden" name="collection" value="background" />
                    <select name="section_key" required class="rounded-xl border-slate-200 text-xs">
                        @foreach ($sections as $sec)
                            <option value="{{ $sec['key'] }}">{{ $sec['label'] }}</option>
                        @endforeach
                    </select>
                    <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm" required class="text-xs text-slate-600" />
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                        Pasang Latar Section
                    </button>
                </form>

                @if ($mediaGrouped['backgrounds']->isNotEmpty())
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($mediaGrouped['backgrounds'] as $secKey => $bgItem)
                            <div class="rounded-xl border border-slate-200 p-2 text-xs">
                                @if ($bgItem->isVideo())
                                    <video autoplay muted loop playsinline controls class="h-24 w-full rounded-lg bg-black object-cover">
                                        <source src="{{ $bgItem->url() }}" type="{{ $bgItem->mime_type ?: 'video/mp4' }}" />
                                    </video>
                                @else
                                    <img src="{{ $bgItem->thumbnailUrl() }}" alt="{{ $secKey }}" class="h-24 w-full rounded-lg object-cover" />
                                @endif
                                <div class="mt-2 flex items-center justify-between gap-1">
                                    <span class="truncate font-mono font-semibold text-slate-700">
                                        {{ $secKey }}
                                        @if ($bgItem->isVideo())
                                            <span class="ml-1 rounded bg-indigo-100 px-1 py-0.5 font-sans text-[10px] font-bold text-indigo-700">VIDEO</span>
                                        @endif
                                    </span>
                                    <form method="POST" action="{{ route('events.media.destroy', [$event, $bgItem]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- PANEL 3: MUSIK LATAR (MP3) -->
        <div x-show="panel === 'music'" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-5">
            <div>
                <h3 class="text-base font-bold text-slate-900">Musik Latar Undangan (MP3)</h3>
                <p class="text-xs text-slate-500">Maksimal 5 lagu MP3 per event (maks. 10 MB per file). Tamu dapat memilih lagu lewat pemutar mini.</p>
            </div>
            @if ($errors->has('file'))
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first('file') }}
                </div>
            @endif

            <form method="POST" action="{{ route('events.media.store', $event) }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="collection" value="music" />
                <input type="text" name="title" required placeholder="Judul Lagu (mis. Akad Akustik)" class="rounded-xl border-slate-200 text-xs" />
                <input type="file" name="file" accept=".mp3,audio/mpeg" required class="text-xs text-slate-600" />
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    Unggah Lagu MP3
                </button>
            </form>

            <div class="space-y-3">
                @forelse ($mediaGrouped['music'] as $track)
                    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <form method="POST" action="{{ route('events.media.update', [$event, $track]) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="title" value="{{ $track->title }}" class="rounded-lg border-slate-200 text-xs font-semibold" />
                                <button type="submit" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah Nama</button>
                            </form>
                            <audio controls class="mt-2 h-8 w-full max-w-sm">
                                <source src="{{ $track->url() }}" type="audio/mpeg" />
                            </audio>
                        </div>
                        <form method="POST" action="{{ route('events.media.destroy', [$event, $track]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus Lagu</button>
                        </form>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50 py-8 text-center text-xs text-slate-500">
                        Belum ada lagu MP3 diunggah untuk event ini.
                    </p>
                @endforelse
            </div>
        </div>

        <!-- PANEL 4: SISTEM TEMA, GENERATOR PALET, WCAG AA & LIVE MOBILE PREVIEW -->
        <div x-show="panel === 'theme'" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-7">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tema, Mode Undangan &amp; Kustomisasi CSS Variables</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih gaya Standard atau Animasi, ganti preset kapan saja tanpa kehilangan konten, atau buat palet kustom dari 2–3 warna.</p>
                </div>

                <!-- Pilihan Jenis Undangan: Standard vs Animasi -->
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Jenis Undangan</span>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                            :class="invitationMode === 'animated' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700'"
                            x-text="invitationMode === 'animated' ? 'Mode Animasi Aktif' : 'Mode Standard Aktif'"
                        ></span>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        @foreach ($invitationModes ?? \App\Enums\InvitationMode::cases() as $mode)
                            <button
                                type="button"
                                @click="invitationMode = '{{ $mode->value }}'"
                                :class="invitationMode === '{{ $mode->value }}'
                                    ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600'
                                    : 'border-slate-200 bg-white hover:bg-slate-50'"
                                class="rounded-xl border p-3.5 text-left transition"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-900">{{ $mode->label() }}</span>
                                    @if ($mode->value === 'animated')
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Premium FX</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ $mode->description() }}</p>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Pilihan 5 Preset Warna (Hanya tampil pada Mode Standard) -->
                <div x-show="invitationMode === 'standard'" class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Preset Tema Warna (Standard)</span>
                        <span class="text-[11px] text-slate-400">Pilih palet bawaan atau tema EO</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        <template x-for="preset in themesList" :key="preset.id">
                            <button
                                type="button"
                                @click="selectPreset(preset)"
                                :class="Number(selectedThemeId) === Number(preset.id) ? 'border-indigo-600 bg-indigo-50/60 ring-1 ring-indigo-600' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                class="rounded-xl border p-3 text-left transition"
                            >
                                <div class="flex -space-x-1">
                                    <span class="h-4 w-4 rounded-full border border-white" :style="'background:' + (preset.tokens['--color-bg'] || '#fff')"></span>
                                    <span class="h-4 w-4 rounded-full border border-white" :style="'background:' + (preset.tokens['--color-primary'] || '#8C6239')"></span>
                                    <span class="h-4 w-4 rounded-full border border-white" :style="'background:' + (preset.tokens['--color-accent'] || '#C9A27E')"></span>
                                </div>
                                <p class="mt-2 truncate text-xs font-bold text-slate-900" x-text="preset.name"></p>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Pilihan 4 Template Animasi (Otomatis tampil saat Mode Undangan Animasi dipilih) -->
                <div x-cloak x-show="invitationMode === 'animated'" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Pilihan Template Animasi</span>
                        <span class="text-[11px] text-slate-500">Klik template untuk menerapkan ilustrasi, bingkai &amp; palet warnanya</span>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <template x-for="tpl in animationTemplatesList" :key="tpl.value">
                            <button
                                type="button"
                                @click="selectAnimationTemplate(tpl)"
                                :class="animationTemplate === tpl.value
                                    ? 'border-indigo-600 bg-indigo-50/60 ring-1 ring-indigo-600 shadow-xs'
                                    : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70'"
                                class="group overflow-hidden rounded-2xl border text-left transition"
                            >
                                <div
                                    class="relative h-24 w-full overflow-hidden border-b border-slate-100"
                                    :style="'background-color:' + tpl.swatches[0]"
                                >
                                    <img :src="tpl.assets.side" alt="" class="pointer-events-none absolute inset-y-0 -left-2 h-full w-auto max-w-none opacity-85" />
                                    <div class="pointer-events-none absolute inset-y-0 -right-2 h-full -scale-x-100">
                                        <img :src="tpl.assets.side" alt="" class="h-full w-auto max-w-none opacity-85" />
                                    </div>
                                    <img :src="tpl.assets.top" alt="" class="pointer-events-none absolute inset-x-0 top-0 max-h-12 w-full object-contain object-top opacity-95" />
                                    <img :src="tpl.assets.bottom" alt="" class="pointer-events-none absolute inset-x-0 bottom-0 max-h-14 w-full object-contain object-bottom opacity-95" />
                                    <div class="relative z-10 flex h-full flex-col items-center justify-center px-3 text-center">
                                        <span
                                            class="rounded-full bg-white/85 px-2.5 py-0.5 text-[10px] font-bold shadow-xs backdrop-blur-xs"
                                            :style="'color:' + tpl.swatches[1]"
                                            x-text="tpl.badge"
                                        ></span>
                                    </div>
                                </div>
                                <div class="p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-900" x-text="tpl.label"></p>
                                        <div class="flex -space-x-1">
                                            <template x-for="(sw, sIdx) in tpl.swatches" :key="sIdx">
                                                <span class="h-3.5 w-3.5 rounded-full border border-white shadow-2xs" :style="'background:' + sw"></span>
                                            </template>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500" x-text="tpl.description"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Pengaturan Slide Show & Efek Keluar Tulisan (Hanya ini yang dapat diatur pada Mode Animasi) -->
                <div x-cloak x-show="invitationMode === 'animated'" class="space-y-4 rounded-2xl border border-indigo-100 bg-indigo-50/40 p-5">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-950">Pengaturan Slide Show &amp; Efek Keluar Tulisan</span>
                            <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-semibold text-slate-600 border border-indigo-100">Warna &amp; Font Template Terkunci</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-600">
                            Pada mode Undangan Animasi, palet warna &amp; tipografi sudah dikunci sesuai template. Anda cukup mengatur efek slide show dan animasi keluarnya tulisan.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Efek Transisi Slide Show Antar Halaman</label>
                            <select x-model="animationSettings.slide_transition" class="mt-1 w-full rounded-xl border-slate-200 bg-white text-xs">
                                <option value="fade">Fade Halus (Crossfade)</option>
                                <option value="slide">Slide Geser Vertikal</option>
                                <option value="zoom">Zoom Sinematik</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Putar Otomatis Halaman (Auto-Play Slide Show)</label>
                            <select x-model.number="animationSettings.auto_play_seconds" class="mt-1 w-full rounded-xl border-slate-200 bg-white text-xs">
                                <option value="0">Manual Scroll / Swipe Saja</option>
                                <option value="5">Otomatis Pindah Setiap 5 Detik</option>
                                <option value="8">Otomatis Pindah Setiap 8 Detik</option>
                                <option value="12">Otomatis Pindah Setiap 12 Detik</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Efek Keluar Tulisan &amp; Judul</label>
                            <select x-model="animationSettings.text_effect" class="mt-1 w-full rounded-xl border-slate-200 bg-white text-xs">
                                <option value="elegance">Elegance Fade Up (Halus &amp; Klasik)</option>
                                <option value="typewriter">Mesin Ketik / Typewriter Reveal</option>
                                <option value="zoom-pop">Zoom Pop Elastis</option>
                                <option value="glide">Geser Kiri–Kanan Bergantian</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Kecepatan Animasi Tulisan</label>
                            <select x-model="animationSettings.text_speed" class="mt-1 w-full rounded-xl border-slate-200 bg-white text-xs">
                                <option value="fast">Cepat &amp; Dinamis</option>
                                <option value="normal">Normal Seimbang</option>
                                <option value="slow">Lambat &amp; Dramatis</option>
                            </select>
                        </div>
                    </div>

                    <div class="rounded-xl border border-indigo-100 bg-white p-3.5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-slate-800">
                                <input type="checkbox" x-model="animationSettings.bg_slideshow" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Aktifkan Background Slideshow Foto dari Galeri (kecuali section bervideo)</span>
                            </label>
                            <div x-show="animationSettings.bg_slideshow" class="flex items-center gap-2">
                                <span class="text-[11px] text-slate-500">Ganti tiap:</span>
                                <select x-model.number="animationSettings.bg_slideshow_seconds" class="rounded-lg border-slate-200 py-1 text-xs">
                                    <option value="4">4 Detik</option>
                                    <option value="5">5 Detik</option>
                                    <option value="6">6 Detik</option>
                                    <option value="8">8 Detik</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Generator 3 Warna Dasar (Hanya Mode Standard) -->
                <div x-show="invitationMode === 'standard'" class="rounded-2xl border border-indigo-100 bg-indigo-50/40 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-indigo-900">Pilih 2–3 Warna &rarr; Buat Palet Turunan</span>
                        <button type="button" @click="generateDerivedPalette()" class="rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                            Generate Palet Turunan
                        </button>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Primary</label>
                            <div class="mt-1 flex items-center gap-1.5">
                                <input type="color" x-model="tokens['--color-primary']" class="h-8 w-10 cursor-pointer rounded border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-primary']" class="w-full rounded-lg border-slate-200 font-mono text-[11px]" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Accent</label>
                            <div class="mt-1 flex items-center gap-1.5">
                                <input type="color" x-model="tokens['--color-accent']" class="h-8 w-10 cursor-pointer rounded border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-accent']" class="w-full rounded-lg border-slate-200 font-mono text-[11px]" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Background</label>
                            <div class="mt-1 flex items-center gap-1.5">
                                <input type="color" x-model="tokens['--color-bg']" class="h-8 w-10 cursor-pointer rounded border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-bg']" class="w-full rounded-lg border-slate-200 font-mono text-[11px]" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Token Turunan & Google Fonts (Hanya Mode Standard) -->
                <div x-show="invitationMode === 'standard'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Surface</label>
                        <input type="text" x-model="tokens['--color-surface']" class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Text</label>
                        <input type="text" x-model="tokens['--color-text']" class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Muted</label>
                        <input type="text" x-model="tokens['--color-muted']" class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Overlay</label>
                        <input type="text" x-model="tokens['--color-overlay']" class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Font Judul</label>
                        <select x-model="tokens['--font-heading']" class="mt-1 w-full rounded-xl border-slate-200 text-xs">
                            @foreach ($fonts as $meta)
                                <option value="{{ $meta['stack'] }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Font Isi</label>
                        <select x-model="tokens['--font-body']" class="mt-1 w-full rounded-xl border-slate-200 text-xs">
                            @foreach ($fonts as $meta)
                                <option value="{{ $meta['stack'] }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Pemeriksa Kontras WCAG AA (Hanya Mode Standard) -->
                <div x-show="invitationMode === 'standard'" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Pemeriksa Kontras WCAG AA</h3>
                    <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <template x-for="item in contrastChecks()" :key="item.label">
                            <div class="flex items-center justify-between rounded-xl border bg-white px-3 py-2 text-xs" :class="item.passes ? 'border-emerald-200' : 'border-amber-300 bg-amber-50/50'">
                                <span x-text="item.label"></span>
                                <span
                                    class="rounded-full px-2 py-0.5 font-mono text-[11px] font-bold"
                                    :class="item.passes ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-200 text-amber-900'"
                                    x-text="item.ratio + ':1 ' + (item.passes ? 'AA' : 'Kurang!')"
                                ></span>
                            </div>
                        </template>
                    </div>
                    <p x-show="contrastChecks().some(i => !i.passes)" class="mt-2 text-xs font-medium text-amber-700">
                        Peringatan: Kontras kurang dari 4.5:1 pada elemen bertanda kuning! Disarankan menyesuaikan warna agar teks tetap terbaca jelas.
                    </p>
                </div>

                <!-- Form Simpan Tema / Pengaturan Animasi -->
                <form method="POST" action="{{ route('events.editor.theme', $event) }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="theme_id" :value="selectedThemeId || ''" />
                    <input type="hidden" name="invitation_mode" :value="invitationMode" />
                    <input type="hidden" name="animation_template" :value="animationTemplate" />
                    <input type="hidden" name="animation_settings[slide_transition]" :value="animationSettings.slide_transition" />
                    <input type="hidden" name="animation_settings[auto_play_seconds]" :value="animationSettings.auto_play_seconds" />
                    <input type="hidden" name="animation_settings[bg_slideshow]" :value="animationSettings.bg_slideshow ? 1 : 0" />
                    <input type="hidden" name="animation_settings[bg_slideshow_seconds]" :value="animationSettings.bg_slideshow_seconds" />
                    <input type="hidden" name="animation_settings[text_effect]" :value="animationSettings.text_effect" />
                    <input type="hidden" name="animation_settings[text_speed]" :value="animationSettings.text_speed" />
                    <template x-if="invitationMode === 'standard'">
                        <div>
                            <template x-for="(val, key) in tokens" :key="key">
                                <input type="hidden" :name="`theme_tokens[${key}]`" :value="val" />
                            </template>
                        </div>
                    </template>

                    <div x-show="invitationMode === 'standard'" class="flex items-center gap-2">
                        <input type="text" x-model="newOrgThemeName" placeholder="Nama tema baru EO..." class="rounded-xl border-slate-200 text-xs" />
                        <button type="button" @click="saveAsOrgTheme()" class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                            Simpan ke Pustaka EO
                        </button>
                    </div>

                    <button type="submit" class="ml-auto rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        <span x-text="invitationMode === 'animated' ? 'Terapkan Template &amp; Animasi' : 'Terapkan Tema ke Event'">Terapkan Tema ke Event</span>
                    </button>
                </form>
            </div>

            <!-- Live Mobile Preview -->
            <div class="flex flex-col items-center rounded-2xl border border-slate-200/80 bg-slate-100/80 p-6 lg:col-span-5">
                <div class="mb-3 flex items-center gap-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pratinjau Langsung Versi Mobile (360px)</p>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                        :class="invitationMode === 'animated' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700'"
                        x-text="invitationMode === 'animated' ? ('Animasi · ' + activeAnimationTemplate().label) : 'Standard'"
                    ></span>
                </div>
                <div class="relative w-full max-w-[360px] overflow-hidden rounded-[2rem] border-[6px] border-slate-800 shadow-2xl" :style="previewCssVars()">
                    <div class="relative min-h-[540px]" style="background-color: var(--color-bg); color: var(--color-text); font-family: var(--font-body);">
                        <div class="relative overflow-hidden px-5 py-12 text-center text-white" style="background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(135deg, var(--color-primary), var(--color-accent));">
                            <template x-if="invitationMode === 'animated'">
                                <div class="pointer-events-none absolute inset-0 overflow-hidden">
                                    <img :src="activeAnimationTemplate().assets.side" alt="" class="inv-garland-img-l absolute inset-y-0 -left-2 h-full w-auto max-w-none opacity-90" />
                                    <div class="absolute inset-y-0 -right-2 h-full -scale-x-100">
                                        <img :src="activeAnimationTemplate().assets.side" alt="" class="inv-garland-img-r h-full w-auto max-w-none opacity-90" />
                                    </div>
                                    <img :src="activeAnimationTemplate().assets.top" alt="" class="inv-vines-img absolute inset-x-0 -top-1 max-h-16 w-full object-contain object-top opacity-95" />
                                    <img :src="activeAnimationTemplate().assets.bottom" alt="" class="inv-bouquet-img absolute inset-x-0 -bottom-1 max-h-20 w-full object-contain object-bottom opacity-95" />
                                    <div class="absolute inset-3 rounded-t-[110px] rounded-b-2xl border border-white/35"></div>
                                    <span class="inv-preview-petal left-8 top-10"></span>
                                    <span class="inv-preview-petal right-10 top-16" style="animation-delay: 1.1s;"></span>
                                    <span class="inv-preview-petal left-1/3 top-24" style="animation-delay: 2.0s;"></span>
                                </div>
                            </template>
                            <p class="relative z-10 text-[10px] uppercase tracking-[0.25em] opacity-85">Undangan Pernikahan</p>
                            <h3 class="relative z-10 mt-2 text-3xl font-bold" style="font-family: var(--font-heading);" x-text="content.couple_title || 'Pasangan'"></h3>
                            <p class="relative z-10 mt-2 text-xs opacity-90">Kepada Yth. Budi Santoso</p>
                            <span
                                class="relative z-10 mt-4 inline-block rounded-full px-4 py-1.5 text-xs font-semibold text-white"
                                :class="invitationMode === 'animated' ? 'inv-btn-shimmer shadow-lg' : ''"
                                style="background-color: var(--color-primary);"
                            >
                                Buka Undangan
                            </span>
                        </div>
                        <div class="space-y-4 p-5">
                            <div
                                class="relative rounded-2xl p-4 text-center shadow-xs transition"
                                :class="invitationMode === 'animated' ? 'rounded-t-[2.5rem] ring-1 ring-inset' : ''"
                                :style="invitationMode === 'animated' ? 'background-color: var(--color-surface); --tw-ring-color: var(--color-accent);' : 'background-color: var(--color-surface);'"
                            >
                                <p class="text-xs italic" style="color: var(--color-muted);" x-text="content.quote ? '“' + content.quote.slice(0, 90) + '...”' : ''"></p>
                                <h4 class="mt-3 text-lg font-bold" style="font-family: var(--font-heading); color: var(--color-primary);">
                                    {{ $event->venue ?: 'Lokasi Acara' }}
                                </h4>
                                <button type="button" class="mt-3 w-full rounded-xl py-2 text-xs font-semibold text-white" style="background-color: var(--color-primary);">
                                    Konfirmasi RSVP
                                </button>
                            </div>
                        </div>
                        <template x-if="invitationMode === 'animated'">
                            <div class="pointer-events-none absolute bottom-3 left-3 flex h-9 w-9 items-center justify-center rounded-full shadow-lg inv-vinyl-spin" style="background: radial-gradient(circle, var(--color-accent) 0 22%, #111827 24% 48%, #27272a 50% 56%, #09090b 58% 100%);">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function eventEditor({ initialPanel, contentData, sectionsData, initialThemeId, initialInvitationMode, initialAnimationTemplate, initialAnimationSettings, animationTemplatesList, initialTokens, themesList, reorderUrl, saveOrgThemeUrl, csrfToken }) {
            return {
                panel: initialPanel || 'content',
                content: contentData,
                sessions: contentData.sessions || [],
                stories: contentData.stories || [],
                bankAccounts: contentData.bank_accounts || [],
                sections: sectionsData || [],
                selectedThemeId: initialThemeId,
                invitationMode: initialInvitationMode || 'standard',
                animationTemplate: initialAnimationTemplate || 'vintage-garden',
                animationSettings: {
                    slide_transition: 'fade',
                    auto_play_seconds: 0,
                    bg_slideshow: false,
                    bg_slideshow_seconds: 5,
                    text_effect: 'elegance',
                    text_speed: 'normal',
                    ...(initialAnimationSettings || {}),
                },
                animationTemplatesList: animationTemplatesList || [],
                tokens: { ...initialTokens },
                themesList: themesList || [],
                newOrgThemeName: '',
                draggedMediaId: null,

                addSession() {
                    this.sessions.push({ title: 'Sesi Baru', date: '', start_time: '10:00', end_time: '12:00', venue: '', address: '', maps_url: '' });
                },

                addStory() {
                    this.stories.push({ title: '', date: '', description: '' });
                },

                addBank() {
                    this.bankAccounts.push({ bank: '', account_number: '', account_name: '' });
                },

                moveSection(idx, delta) {
                    const target = idx + delta;
                    if (target < 0 || target >= this.sections.length) return;
                    const item = this.sections.splice(idx, 1)[0];
                    this.sections.splice(target, 0, item);
                },

                dragStart(e) {
                    this.draggedMediaId = e.currentTarget.dataset.mediaId;
                },

                async dragDrop(e) {
                    const targetEl = e.currentTarget;
                    const targetId = targetEl.dataset.mediaId;
                    if (!this.draggedMediaId || this.draggedMediaId === targetId) return;

                    const container = document.getElementById('gallery-sortable');
                    const draggedEl = container.querySelector(`[data-media-id="${this.draggedMediaId}"]`);
                    if (draggedEl && targetEl) {
                        const children = Array.from(container.children);
                        if (children.indexOf(draggedEl) < children.indexOf(targetEl)) {
                            targetEl.after(draggedEl);
                        } else {
                            targetEl.before(draggedEl);
                        }
                    }

                    const ids = Array.from(container.children).map(el => Number(el.dataset.mediaId));
                    await fetch(reorderUrl, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ ids }),
                    });
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Urutan galeri diperbarui.' } }));
                },

                selectPreset(preset) {
                    this.selectedThemeId = preset.id;
                    this.tokens = { ...this.tokens, ...preset.tokens };
                },

                selectAnimationTemplate(tpl) {
                    this.animationTemplate = tpl.value;
                    if (tpl && tpl.tokens) {
                        this.tokens = { ...this.tokens, ...tpl.tokens };
                    }
                },

                activeAnimationTemplate() {
                    return this.animationTemplatesList.find(t => t.value === this.animationTemplate)
                        || this.animationTemplatesList[0]
                        || { value: 'vintage-garden', label: 'Vintage Garden', assets: { side: '', top: '', bottom: '' } };
                },

                previewCssVars() {
                    return Object.entries(this.tokens).map(([k, v]) => `${k}: ${v}`).join('; ');
                },

                hexToRgb(hex) {
                    const clean = (hex || '#000000').replace('#', '');
                    const full = clean.length === 3 ? clean.split('').map(c => c + c).join('') : clean.padEnd(6, '0').slice(0, 6);
                    return [parseInt(full.slice(0, 2), 16) || 0, parseInt(full.slice(2, 4), 16) || 0, parseInt(full.slice(4, 6), 16) || 0];
                },

                rgbToHex(r, g, b) {
                    return '#' + [r, g, b].map(x => Math.max(0, Math.min(255, Math.round(x))).toString(16).padStart(2, '0')).join('').toUpperCase();
                },

                mixHex(hexA, hexB, w) {
                    const [r1, g1, b1] = this.hexToRgb(hexA);
                    const [r2, g2, b2] = this.hexToRgb(hexB);
                    return this.rgbToHex(r1 * (1 - w) + r2 * w, g1 * (1 - w) + g2 * w, b1 * (1 - w) + b2 * w);
                },

                luminance(hex) {
                    const rgb = this.hexToRgb(hex).map(v => {
                        const c = v / 255;
                        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
                    });
                    return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
                },

                contrastRatio(hexA, hexB) {
                    const l1 = this.luminance(hexA);
                    const l2 = this.luminance(hexB);
                    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
                },

                overlayToSolidHex(overlayStr, backdropHex) {
                    const match = String(overlayStr || '').match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([0-9.]+))?\s*\)/i);
                    if (!match) return overlayStr?.startsWith('#') ? overlayStr : '#1F2937';
                    const [br, bg, bb] = this.hexToRgb(backdropHex);
                    const a = match[4] !== undefined ? Math.max(0, Math.min(1, parseFloat(match[4]))) : 1;
                    return this.rgbToHex(parseInt(match[1]) * a + br * (1 - a), parseInt(match[2]) * a + bg * (1 - a), parseInt(match[3]) * a + bb * (1 - a));
                },

                generateDerivedPalette() {
                    const primary = this.tokens['--color-primary'] || '#8C6239';
                    const accent = this.tokens['--color-accent'] || '#C9A27E';
                    const bg = this.tokens['--color-bg'] || '#FAF7F2';
                    const isDark = this.luminance(bg) < 0.35;

                    if (isDark) {
                        this.tokens['--color-surface'] = this.mixHex(bg, '#FFFFFF', 0.08);
                        this.tokens['--color-text'] = '#FAF7F2';
                        this.tokens['--color-muted'] = this.mixHex('#FAF7F2', bg, 0.28);
                        const [or, og, ob] = this.hexToRgb(this.mixHex(bg, '#000000', 0.35));
                        this.tokens['--color-overlay'] = `rgba(${or}, ${og}, ${ob}, 0.72)`;
                    } else {
                        this.tokens['--color-surface'] = '#FFFFFF';
                        let text = this.mixHex(primary, '#111827', 0.72);
                        if (this.contrastRatio(text, bg) < 4.5) text = '#1F2937';
                        this.tokens['--color-text'] = text;
                        this.tokens['--color-muted'] = this.mixHex(text, bg, 0.38);
                        const [or, og, ob] = this.hexToRgb(this.mixHex(primary, '#111827', 0.65));
                        this.tokens['--color-overlay'] = `rgba(${or}, ${og}, ${ob}, 0.65)`;
                    }
                },

                contrastChecks() {
                    const bg = this.tokens['--color-bg'] || '#FAF7F2';
                    const surface = this.tokens['--color-surface'] || '#FFFFFF';
                    const text = this.tokens['--color-text'] || '#1F2937';
                    const primary = this.tokens['--color-primary'] || '#8C6239';
                    const overlaySolid = this.overlayToSolidHex(this.tokens['--color-overlay'], bg);

                    return [
                        { label: 'Teks di atas Background', a: text, b: bg },
                        { label: 'Teks di atas Surface', a: text, b: surface },
                        { label: 'Putih di atas Overlay', a: '#FFFFFF', b: overlaySolid },
                        { label: 'Putih di atas Primary', a: '#FFFFFF', b: primary },
                    ].map(p => {
                        const r = Math.round(this.contrastRatio(p.a, p.b) * 100) / 100;
                        return { label: p.label, ratio: r, passes: r >= 4.5 };
                    });
                },

                async submitImageUpload(e) {
                    const form = e.currentTarget;
                    if (form.dataset.uploading === '1') return;

                    const fileInput = form.querySelector('input[type="file"]');
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const file = fileInput?.files?.[0];
                    if (!file) return;

                    const optimizableTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    const isVideo = file.type.startsWith('video/') || /\.(mp4|webm)$/i.test(file.name || '');

                    if (isVideo && file.size > 30 * 1024 * 1024) {
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Ukuran video maksimal 30 MB.' } }));
                        return;
                    }

                    form.dataset.uploading = '1';
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = optimizableTypes.includes(file.type)
                            ? 'Mengompres & mengunggah...'
                            : (isVideo ? 'Mengunggah video...' : 'Mengunggah...');
                    }

                    if (optimizableTypes.includes(file.type)) {
                        try {
                            const optimized = await this.compressImageFile(file, 2000);
                            if (optimized && typeof DataTransfer !== 'undefined') {
                                const dt = new DataTransfer();
                                dt.items.add(optimized);
                                fileInput.files = dt.files;
                            }
                        } catch (_) {
                            // Biarkan validasi server menangani jika file gagal didekode browser
                        }
                    }

                    HTMLFormElement.prototype.submit.call(form);
                },

                async compressImageFile(file, maxDim) {
                    let source = null;
                    let width = 0;
                    let height = 0;
                    let revokeUrl = null;

                    try {
                        if (typeof createImageBitmap === 'function') {
                            source = await createImageBitmap(file);
                            width = source.width;
                            height = source.height;
                        } else {
                            revokeUrl = URL.createObjectURL(file);
                            source = await new Promise((resolve, reject) => {
                                const img = new Image();
                                img.onload = () => resolve(img);
                                img.onerror = reject;
                                img.src = revokeUrl;
                            });
                            width = source.naturalWidth || source.width;
                            height = source.naturalHeight || source.height;
                        }

                        if (!width || !height) return null;
                        if (file.size <= 1500 * 1024 && Math.max(width, height) <= maxDim) {
                            return null;
                        }

                        const scale = Math.min(1, maxDim / Math.max(width, height));
                        const targetW = Math.max(1, Math.round(width * scale));
                        const targetH = Math.max(1, Math.round(height * scale));

                        const canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) return null;

                        ctx.drawImage(source, 0, 0, targetW, targetH);

                        const toBlobAsync = (mime, quality) => new Promise((resolve) => canvas.toBlob(resolve, mime, quality));
                        let blob = await toBlobAsync('image/webp', 0.86);
                        if (!blob || blob.type !== 'image/webp') {
                            blob = await toBlobAsync('image/jpeg', 0.86);
                        }
                        if (blob && blob.size > 3500 * 1024) {
                            const retry = await toBlobAsync(blob.type, 0.74);
                            if (retry) blob = retry;
                        }

                        canvas.width = 0;
                        canvas.height = 0;

                        if (!blob) return null;
                        if (blob.size >= file.size && Math.max(width, height) <= maxDim) {
                            return null;
                        }

                        const baseName = (file.name || 'photo').replace(/\.[^.]+$/, '');
                        const ext = blob.type === 'image/webp' ? '.webp' : '.jpg';

                        return new File([blob], baseName + ext, {
                            type: blob.type,
                            lastModified: Date.now(),
                        });
                    } finally {
                        if (source && typeof source.close === 'function') {
                            source.close();
                        }
                        if (revokeUrl) {
                            URL.revokeObjectURL(revokeUrl);
                        }
                    }
                },

                async saveAsOrgTheme() {
                    const name = this.newOrgThemeName.trim();
                    if (!name) {
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Isi nama tema terlebih dahulu.' } }));
                        return;
                    }
                    const res = await fetch(saveOrgThemeUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ name, tokens: this.tokens }),
                    });
                    const data = await res.json();
                    if (res.ok && data.theme) {
                        this.themesList.push({ id: data.theme.id, name: data.theme.name, tokens: data.theme.default_tokens, is_preset: false });
                        this.selectedThemeId = data.theme.id;
                        this.newOrgThemeName = '';
                        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message } }));
                    }
                },
            };
        }
    </script>
</x-app-layout>
