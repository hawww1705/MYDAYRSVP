<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $content['couple_title'] }} — {{ $event->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $googleFontsUrl }}" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            @foreach ($tokens as $tokenKey => $tokenValue)
                {{ $tokenKey }}: {!! $tokenValue !!};
            @endforeach
        }
        .invitation-root {
            background-color: var(--color-bg);
            color: var(--color-text);
            font-family: var(--font-body);
        }
        .font-heading {
            font-family: var(--font-heading);
        }
        .theme-surface {
            background-color: var(--color-surface);
            border-radius: var(--radius);
        }
        .theme-primary-btn {
            background-color: var(--color-primary);
            color: #ffffff;
        }
        .theme-accent-text {
            color: var(--color-accent);
        }
        .theme-primary-text {
            color: var(--color-primary);
        }
        .theme-muted-text {
            color: var(--color-muted);
        }
    </style>
</head>
<body class="invitation-root antialiased">
    @php
        $coverMedia = $mediaGrouped['cover'];
        $groomMedia = $mediaGrouped['groom'];
        $brideMedia = $mediaGrouped['bride'];
        $qrisMedia = $mediaGrouped['qris'];
        $galleryMedia = $mediaGrouped['gallery'];
        $backgrounds = $mediaGrouped['backgrounds'];
        $musicTracks = $mediaGrouped['music']->map(fn ($m) => [
            'id' => $m->id,
            'title' => $m->title ?: 'Musik Latar',
            'url' => $m->url(),
        ])->values();

        $countdownTarget = ($event->ceremony_date ?? $event->event_date)?->copy()->timezone('Asia/Jakarta')->toIso8601String();
        $firstSession = $content['sessions'][0] ?? null;
        $gcalStart = ($event->ceremony_date ?? $event->event_date)?->copy()->utc()->format('Ymd\THis\Z');
        $gcalEnd = ($event->ceremony_date ?? $event->event_date)?->copy()->addHours(3)->utc()->format('Ymd\THis\Z');
        $gcalUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
            .'&text='.urlencode($content['couple_title'].' - '.$event->name)
            .'&dates='.$gcalStart.'/'.$gcalEnd
            .'&location='.urlencode(trim(($event->venue ?? '').' '.($event->venue_address ?? '')))
            .'&details='.urlencode($event->publicUrl());
        $hasCoverSection = collect($sections)->contains('key', 'cover');
        $leftShowcaseMedia = $coverMedia ?? $backgrounds->get('cover');
        $rightHeroAlternateMedia = $backgrounds->get('cover') ?? $galleryMedia->first();
        $leftShowcaseStyle = $leftShowcaseMedia
            ? "background-image: linear-gradient(180deg, rgba(0,0,0,0.45) 0%, var(--color-overlay) 55%, rgba(0,0,0,0.58) 100%), url('".e($leftShowcaseMedia->url())."'); background-size: cover; background-position: center;"
            : 'background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(155deg, var(--color-primary), var(--color-accent));';
    @endphp

    <div
        x-data="publicInvitation({
            eventId: {{ $event->id }},
            initiallyOpened: {{ (! $hasCoverSection || session('rsvp_success') || $errors->any() || request()->has('wish_page')) ? 'true' : 'false' }},
            countdownTarget: @js($countdownTarget),
            tracks: @js($musicTracks),
            gallery: @js($galleryMedia->map(fn ($g) => ['url' => $g->url(), 'caption' => $g->caption ?? $g->title ?? ''])->values())
        })"
        x-init="init()"
        @keydown.window="handleKey($event)"
        class="relative h-screen h-dvh w-full overflow-hidden"
    >
        <!-- Desktop Split-Screen Left Fixed Panel (muncul setelah Buka Undangan di layar >= 1024px) -->
        <aside
            x-cloak
            x-show="opened"
            x-transition.opacity.duration.500ms
            class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:right-[460px] lg:z-20 lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-14 text-white overflow-hidden"
            style="{{ $leftShowcaseStyle }}"
        >
            <div class="max-w-xl">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-white/85">
                    Undangan Pernikahan
                </p>
                <h2 class="mt-2 font-heading text-5xl xl:text-6xl font-bold leading-tight text-white drop-shadow-sm">
                    {{ $content['couple_title'] }}
                </h2>
                @if ($event->event_date)
                    <p class="mt-3 text-sm tracking-wide text-white/85">
                        {{ $event->event_date->translatedFormat('l, d F Y') }}
                    </p>
                @endif
            </div>

            <div class="pb-14 text-xs text-white/75 space-y-1">
                @if ($content['hashtag'])
                    <p class="font-semibold tracking-wider text-white/90">{{ $content['hashtag'] }}</p>
                @endif
                @if ($event->venue)
                    <p>{{ $event->venue }}</p>
                @endif
            </div>
        </aside>

        <!-- Floating Mini Music Player (kanan bawah di HP, kiri bawah di desktop) -->
        <template x-if="opened && tracks.length > 0">
            <div class="fixed bottom-4 right-4 lg:bottom-6 lg:left-6 lg:right-auto z-40 flex items-center gap-2 rounded-full border border-white/20 px-3 py-2 text-xs text-white shadow-xl backdrop-blur-md" style="background-color: var(--color-overlay);">
                <button
                    type="button"
                    @click="toggleMusic()"
                    class="flex h-8 w-8 items-center justify-center rounded-full"
                    style="background-color: var(--color-primary);"
                    :aria-label="playing ? 'Jeda musik' : 'Putar musik'"
                >
                    <span x-text="playing ? '❚❚' : '▶'"></span>
                </button>
                <div class="max-w-[140px]">
                    <template x-if="tracks.length === 1">
                        <span class="block truncate font-medium" x-text="currentTrackTitle()"></span>
                    </template>
                    <template x-if="tracks.length > 1">
                        <select
                            x-model.number="selectedTrackId"
                            @change="switchTrack()"
                            class="w-full truncate border-0 bg-transparent p-0 text-xs font-medium text-white focus:ring-0"
                        >
                            <template x-for="track in tracks" :key="track.id">
                                <option :value="track.id" class="text-slate-900" x-text="track.title"></option>
                            </template>
                        </select>
                    </template>
                </div>
            </div>
        </template>

        <!-- Kolom Konten Undangan (Fullscreen sebelum dibuka; kolom kanan 460px scroll snap ketat per halaman setelah dibuka) -->
        <div
            x-ref="pageScroller"
            :class="opened
                ? 'relative mx-auto h-screen h-dvh w-full max-w-[460px] overflow-y-auto snap-y snap-mandatory scroll-smooth shadow-2xl lg:mx-0 lg:ml-auto lg:w-[460px] lg:max-w-none'
                : 'relative h-screen h-dvh w-full overflow-hidden'"
            style="background-color: var(--color-bg);"
        >
        @if ($isAdminPreview)
            <div class="sticky top-0 z-50 bg-amber-500 px-4 py-1.5 text-center text-xs font-semibold text-white">
                Mode Pratinjau Admin (Tidak menambah open_count)
            </div>
        @endif

        @if ($invalidCode)
            <div class="bg-amber-100 px-4 py-2 text-center text-xs text-amber-900">
                Kode undangan tidak dikenali. Menampilkan versi umum undangan.
            </div>
        @endif

        @foreach ($sections as $sectionIdx => $section)
            @php
                $sKey = $section['key'];
                $nextSectionKey = $sections[$sectionIdx + 1]['key'] ?? null;
                $bgMedia = $backgrounds->get($sKey);
                $bgStyle = $bgMedia
                    ? "background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('".e($bgMedia->url())."'); background-size: cover; background-position: center;"
                    : '';
                $nextArrowClass = $bgMedia ? 'text-white/80 hover:text-white' : 'theme-muted-text hover:opacity-80';
                $pageSectionClass = 'relative flex min-h-full min-h-dvh w-full snap-start snap-always flex-col justify-between px-6 py-12';
            @endphp

            @if ($sKey === 'cover')
                <!-- 1. COVER (Fullscreen sebelum dibuka; Hero kanan saat dibuka di desktop) -->
                <section
                    id="section-cover"
                    data-page-section="true"
                    class="relative flex min-h-full min-h-dvh w-full snap-start snap-always flex-col items-center justify-between px-6 py-12 text-center text-white overflow-hidden"
                    style="{{ $coverMedia
                        ? "background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('".e($coverMedia->url())."'); background-size: cover; background-position: center;"
                        : ($bgStyle ?: 'background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(155deg, var(--color-primary), var(--color-accent));') }}"
                >
                    @if ($rightHeroAlternateMedia)
                        <div
                            x-cloak
                            x-show="opened"
                            class="pointer-events-none absolute inset-0 hidden lg:block bg-cover bg-center"
                            style="background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('{{ e($rightHeroAlternateMedia->url()) }}');"
                        ></div>
                    @endif

                    <div class="relative z-10 pt-6">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.28em] opacity-85">Undangan Pernikahan</p>
                        @if ($content['monogram'])
                            <div class="mx-auto mt-4 flex h-14 w-14 items-center justify-center rounded-full border border-white/40 font-heading text-lg font-bold">
                                {{ $content['monogram'] }}
                            </div>
                        @endif
                    </div>

                    <div class="relative z-10 my-8 max-w-2xl space-y-3">
                        <h1
                            :class="opened ? 'font-heading text-4xl font-bold leading-tight tracking-wide sm:text-5xl' : 'font-heading text-4xl font-bold leading-tight tracking-wide sm:text-5xl lg:text-6xl'"
                            class="font-heading text-4xl font-bold leading-tight tracking-wide sm:text-5xl"
                        >
                            {{ $content['couple_title'] }}
                        </h1>
                        <p class="text-sm opacity-90">
                            {{ $event->event_date?->translatedFormat('l, d F Y') }}
                        </p>
                    </div>

                    <div class="relative z-10 w-full max-w-xs">
                        <div x-show="!opened" class="space-y-4 rounded-2xl border border-white/25 bg-black/25 p-5 backdrop-blur-xs">
                            <p class="text-xs uppercase tracking-widest opacity-80">Kepada Yth.</p>
                            <p class="font-heading text-xl font-semibold">
                                {{ $guest ? $guest->name : 'Bapak/Ibu/Saudara/i' }}
                            </p>
                            @if ($guest && $guest->category)
                                <p class="text-[11px] opacity-80">{{ $guest->category }} &middot; Alokasi {{ $guest->pax_allocated }} orang</p>
                            @endif
                            <button
                                type="button"
                                @click="openInvitation()"
                                class="theme-primary-btn inline-flex w-full items-center justify-center gap-2 rounded-full px-5 py-3 text-sm font-semibold shadow-lg transition hover:opacity-95"
                            >
                                <span>Buka Undangan</span>
                            </button>
                        </div>

                        @if ($nextSectionKey)
                            <div x-cloak x-show="opened" class="pb-4 text-center">
                                <a
                                    href="#section-{{ $nextSectionKey }}"
                                    @click.prevent="scrollToSectionById('section-{{ $nextSectionKey }}')"
                                    class="inline-flex flex-col items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.28em] text-white/80 hover:text-white"
                                >
                                    <span>Scroll</span>
                                    <span aria-hidden="true">&darr;</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </section>

            @elseif ($sKey === 'quote')
                <!-- 2. KUTIPAN, MONOGRAM & HASHTAG -->
                <section id="section-quote" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-7 shadow-sm" style="border: 1px solid color-mix(in srgb, var(--color-accent) 25%, transparent);">
                        @if ($content['monogram'])
                            <p class="font-heading text-3xl font-bold theme-primary-text">{{ $content['monogram'] }}</p>
                        @endif
                        @if ($content['quote'])
                            <blockquote class="mt-5 text-sm italic leading-relaxed theme-muted-text">
                                &ldquo;{{ $content['quote'] }}&rdquo;
                            </blockquote>
                        @endif
                        @if ($content['quote_source'])
                            <p class="mt-3 text-xs font-semibold theme-primary-text">{{ $content['quote_source'] }}</p>
                        @endif
                        @if ($content['hashtag'])
                            <p class="mt-5 inline-block rounded-full px-3.5 py-1 text-xs font-semibold" style="background-color: color-mix(in srgb, var(--color-accent) 18%, transparent); color: var(--color-primary);">
                                {{ $content['hashtag'] }}
                            </p>
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'groom')
                <!-- 3. MEMPELAI PRIA -->
                <section id="section-groom" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-7 shadow-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] theme-muted-text">Mempelai Pria</p>
                        @if ($groomMedia)
                            <img
                                src="{{ $groomMedia->thumbnailUrl() }}"
                                srcset="{{ $groomMedia->thumbnailUrl() }} 768w, {{ $groomMedia->url() }} 1600w"
                                sizes="(max-width: 460px) 240px, 280px"
                                alt="{{ $content['groom_full_name'] }}"
                                loading="lazy"
                                class="mx-auto mt-5 h-64 w-52 sm:h-72 sm:w-56 rounded-t-full rounded-b-2xl object-cover shadow-lg ring-4 ring-white/70"
                            />
                        @endif
                        <h2 class="mt-5 font-heading text-2xl sm:text-3xl font-bold theme-primary-text">{{ $content['groom_full_name'] ?: $event->groom_name }}</h2>
                        @if ($content['groom_parents'])
                            <p class="mt-2.5 text-xs leading-relaxed theme-muted-text">{{ $content['groom_parents'] }}</p>
                        @endif
                        @if ($content['groom_instagram'])
                            <a
                                href="https://instagram.com/{{ $content['groom_instagram'] }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-4 inline-flex items-center rounded-full border px-4 py-1.5 text-xs font-semibold theme-primary-text"
                                style="border-color: color-mix(in srgb, var(--color-primary) 35%, transparent);"
                            >
                                {{ '@' . $content['groom_instagram'] }}
                            </a>
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'bride')
                <!-- 4. MEMPELAI WANITA -->
                <section id="section-bride" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-7 shadow-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] theme-muted-text">Mempelai Wanita</p>
                        @if ($brideMedia)
                            <img
                                src="{{ $brideMedia->thumbnailUrl() }}"
                                srcset="{{ $brideMedia->thumbnailUrl() }} 768w, {{ $brideMedia->url() }} 1600w"
                                sizes="(max-width: 460px) 240px, 280px"
                                alt="{{ $content['bride_full_name'] }}"
                                loading="lazy"
                                class="mx-auto mt-5 h-64 w-52 sm:h-72 sm:w-56 rounded-t-full rounded-b-2xl object-cover shadow-lg ring-4 ring-white/70"
                            />
                        @endif
                        <h2 class="mt-5 font-heading text-2xl sm:text-3xl font-bold theme-primary-text">{{ $content['bride_full_name'] ?: $event->bride_name }}</h2>
                        @if ($content['bride_parents'])
                            <p class="mt-2.5 text-xs leading-relaxed theme-muted-text">{{ $content['bride_parents'] }}</p>
                        @endif
                        @if ($content['bride_instagram'])
                            <a
                                href="https://instagram.com/{{ $content['bride_instagram'] }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-4 inline-flex items-center rounded-full border px-4 py-1.5 text-xs font-semibold theme-primary-text"
                                style="border-color: color-mix(in srgb, var(--color-primary) 35%, transparent);"
                            >
                                {{ '@' . $content['bride_instagram'] }}
                            </a>
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'countdown')
                <!-- 5. COUNTDOWN & SIMPAN TANGGAL -->
                <section id="section-countdown" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-6 shadow-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Menghitung Hari</p>
                        <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Menuju Hari Bahagia</h2>
                        <p class="mt-1 text-xs theme-muted-text">Zona waktu Asia/Jakarta (WIB)</p>

                        <div class="mt-5 grid grid-cols-4 gap-2">
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.days">0</span>
                                <span class="text-[11px] theme-muted-text">Hari</span>
                            </div>
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.hours">0</span>
                                <span class="text-[11px] theme-muted-text">Jam</span>
                            </div>
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.minutes">0</span>
                                <span class="text-[11px] theme-muted-text">Menit</span>
                            </div>
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.seconds">0</span>
                                <span class="text-[11px] theme-muted-text">Detik</span>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col gap-2 sm:flex-row">
                            <a
                                href="{{ route('invitations.calendar', $event->slug) }}"
                                class="theme-primary-btn flex-1 rounded-xl px-4 py-2.5 text-xs font-semibold"
                            >
                                Simpan Tanggal (.ics)
                            </a>
                            <a
                                href="{{ $gcalUrl }}"
                                target="_blank"
                                rel="noopener"
                                class="flex-1 rounded-xl border px-4 py-2.5 text-xs font-semibold theme-primary-text"
                                style="border-color: var(--color-primary);"
                            >
                                Google Calendar
                            </a>
                        </div>
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'events')
                <!-- 6. RANGKAIAN SESI ACARA -->
                <section id="section-events" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="my-auto w-full">
                        <div class="mb-6 text-center">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Rangkaian Acara</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Waktu &amp; Lokasi</h2>
                        </div>

                        <div class="space-y-4">
                            @foreach ($content['sessions'] as $session)
                                <div class="theme-surface p-5 text-center shadow-sm">
                                    <h3 class="font-heading text-xl font-bold theme-primary-text">{{ $session['title'] ?? 'Acara' }}</h3>
                                    @if (! empty($session['date']))
                                        <p class="mt-2 text-sm font-semibold">
                                            {{ \Carbon\Carbon::parse($session['date'])->translatedFormat('l, d F Y') }}
                                        </p>
                                    @endif
                                    @if (! empty($session['start_time']))
                                        <p class="mt-1 text-xs theme-muted-text">
                                            Pukul {{ $session['start_time'] }}@if(! empty($session['end_time'])) - {{ $session['end_time'] }}@endif WIB
                                        </p>
                                    @endif
                                    @if (! empty($session['venue']))
                                        <p class="mt-3 text-sm font-semibold">{{ $session['venue'] }}</p>
                                    @endif
                                    @if (! empty($session['address']))
                                        <p class="mt-1 text-xs leading-relaxed theme-muted-text">{{ $session['address'] }}</p>
                                    @endif
                                    @if (! empty($session['maps_url']))
                                        <a
                                            href="{{ $session['maps_url'] }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="theme-primary-btn mt-4 inline-flex items-center rounded-full px-4 py-2 text-xs font-semibold"
                                        >
                                            Buka Google Maps
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'rsvp')
                <!-- 7. FORM RSVP & UCAPAN -->
                <section id="section-rsvp" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-6 shadow-sm">
                        <div class="text-center">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Konfirmasi Kehadiran</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">RSVP &amp; Ucapan</h2>
                            @if ($event->rsvp_deadline)
                                <p class="mt-1 text-[11px] theme-muted-text">
                                    Batas konfirmasi: {{ $event->rsvp_deadline->translatedFormat('d F Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>

                        @if (session('rsvp_success'))
                            <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                                {{ session('rsvp_success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mt-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                                <ul class="list-disc space-y-1 pl-4">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($guest && $guest->responded_at)
                            <div class="mt-4 rounded-xl p-3.5 text-xs" style="background-color: var(--color-bg);">
                                <p class="font-semibold theme-primary-text">
                                    Jawaban Anda tercatat: {{ $guest->rsvp_status->label() }}
                                    @if ($guest->rsvp_status === \App\Enums\RsvpStatus::Attending)
                                        ({{ $guest->pax_confirmed }} orang)
                                    @endif
                                </p>
                                <p class="mt-0.5 text-[11px] theme-muted-text">
                                    Diperbarui {{ $guest->responded_at->translatedFormat('d M Y, H:i') }}.
                                    @if (! $deadlinePassed)
                                        Anda masih dapat mengubah jawaban di bawah ini.
                                    @endif
                                </p>
                            </div>
                        @endif

                        @if (! $canRsvp)
                            <div class="mt-4 rounded-xl p-4 text-center text-xs theme-muted-text" style="background-color: var(--color-bg);">
                                Konfirmasi kehadiran hanya tersedia melalui link undangan pribadi yang Anda terima.
                            </div>
                        @elseif ($deadlinePassed)
                            <div class="mt-4 rounded-xl p-4 text-center text-xs font-semibold theme-muted-text" style="background-color: var(--color-bg);">
                                Batas waktu konfirmasi RSVP untuk acara ini telah berakhir.
                            </div>
                        @else
                            <form
                                method="POST"
                                action="{{ route('invitations.rsvp', $event->slug) }}"
                                x-data="{
                                    rsvpStatus: @js(old('rsvp_status', ($guest && $guest->rsvp_status !== \App\Enums\RsvpStatus::Pending) ? $guest->rsvp_status->value : 'attending')),
                                    submitting: false
                                }"
                                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                                class="mt-5 space-y-4 text-left text-xs"
                            >
                                @csrf
                                <input type="hidden" name="submission_token" value="{{ $submissionToken }}" />
                                @if ($guest)
                                    <input type="hidden" name="access_code" value="{{ $guest->access_code }}" />
                                @endif

                                <!-- Honeypot anti-spam -->
                                <div class="hidden" aria-hidden="true">
                                    <label for="rsvp-website">Website</label>
                                    <input id="rsvp-website" type="text" name="website" value="" tabindex="-1" autocomplete="off" />
                                </div>

                                <div>
                                    <label class="block font-semibold">Nama Tamu</label>
                                    @if ($guest)
                                        <input
                                            type="text"
                                            value="{{ $guest->name }}"
                                            readonly
                                            class="mt-1 w-full cursor-not-allowed rounded-xl border border-slate-300/60 bg-black/5 px-3 py-2.5 text-sm font-semibold opacity-85"
                                        />
                                    @else
                                        <input
                                            type="text"
                                            name="guest_name"
                                            value="{{ old('guest_name') }}"
                                            required
                                            maxlength="120"
                                            placeholder="Tulis nama lengkap Anda"
                                            class="mt-1 w-full rounded-xl border border-slate-300/70 bg-white px-3 py-2.5 text-sm text-slate-900"
                                        />
                                        <p class="mt-1 text-[11px] theme-muted-text">Tamu tanpa kode undangan akan ditandai untuk peninjauan panitia.</p>
                                    @endif
                                </div>

                                <div>
                                    <label class="block font-semibold">Apakah Anda berkenan hadir?</label>
                                    <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 font-semibold transition" :style="rsvpStatus === 'attending' ? 'border-color: var(--color-primary); background-color: color-mix(in srgb, var(--color-primary) 12%, transparent);' : 'border-color: color-mix(in srgb, var(--color-muted) 30%, transparent);'">
                                            <input type="radio" name="rsvp_status" value="attending" x-model="rsvpStatus" class="sr-only" />
                                            <span>Hadir</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 font-semibold transition" :style="rsvpStatus === 'declined' ? 'border-color: var(--color-primary); background-color: color-mix(in srgb, var(--color-primary) 12%, transparent);' : 'border-color: color-mix(in srgb, var(--color-muted) 30%, transparent);'">
                                            <input type="radio" name="rsvp_status" value="declined" x-model="rsvpStatus" class="sr-only" />
                                            <span>Tidak Hadir</span>
                                        </label>
                                    </div>
                                </div>

                                <div x-show="rsvpStatus === 'attending'">
                                    <label for="rsvp-pax" class="block font-semibold">
                                        Jumlah Tamu Hadir (Maks. {{ $maxPax }} orang)
                                    </label>
                                    <select
                                        id="rsvp-pax"
                                        name="pax_confirmed"
                                        :disabled="rsvpStatus !== 'attending'"
                                        class="mt-1 w-full rounded-xl border border-slate-300/70 bg-white px-3 py-2.5 text-sm text-slate-900"
                                    >
                                        @php
                                            $selectedPax = (int) old('pax_confirmed', $guest?->pax_confirmed ?? min($maxPax, $guest?->pax_allocated ?? 1));
                                        @endphp
                                        @for ($i = 1; $i <= $maxPax; $i++)
                                            <option value="{{ $i }}" @selected($selectedPax === $i)>{{ $i }} orang</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label for="rsvp-wish" class="block font-semibold">Ucapan &amp; Doa (Opsional)</label>
                                    <textarea
                                        id="rsvp-wish"
                                        name="wish_message"
                                        rows="3"
                                        maxlength="500"
                                        placeholder="Tulis doa dan ucapan terbaik untuk kedua mempelai..."
                                        class="mt-1 w-full rounded-xl border border-slate-300/70 bg-white px-3 py-2 text-sm text-slate-900"
                                    >{{ old('wish_message') }}</textarea>
                                    @if ($event->wish_moderation)
                                        <p class="mt-1 text-[11px] theme-muted-text">Ucapan akan tampil setelah disetujui panitia.</p>
                                    @endif
                                </div>

                                <button
                                    type="submit"
                                    :disabled="submitting"
                                    class="theme-primary-btn inline-flex w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold shadow-md transition hover:opacity-95 disabled:opacity-60"
                                >
                                    <span x-text="submitting ? 'Mengirim...' : '{{ ($guest && $guest->responded_at) ? 'Perbarui Konfirmasi RSVP' : 'Kirim Konfirmasi RSVP' }}'">
                                        {{ ($guest && $guest->responded_at) ? 'Perbarui Konfirmasi RSVP' : 'Kirim Konfirmasi RSVP' }}
                                    </span>
                                </button>
                            </form>
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'wishes')
                <!-- 8. DAFTAR UCAPAN & DOA (Paginasi + Waktu Relatif) -->
                <section id="section-wishes" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="my-auto w-full">
                        <div class="mb-5 text-center">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Doa &amp; Harapan</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Ucapan Tamu</h2>
                        </div>

                        @if ($wishes->isEmpty())
                            <div class="theme-surface p-6 text-center text-xs theme-muted-text shadow-sm">
                                Belum ada ucapan yang tercatat.
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($wishes as $wish)
                                    <div class="theme-surface p-4 shadow-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold theme-primary-text">{{ $wish->sender_name }}</span>
                                            <span class="text-[11px] theme-muted-text">{{ $wish->created_at?->diffForHumans() }}</span>
                                        </div>
                                        <p class="mt-1.5 text-xs leading-relaxed">{{ $wish->message }}</p>
                                    </div>
                                @endforeach
                            </div>

                            @if ($wishes->hasPages())
                                <div class="mt-4">
                                    {{ $wishes->fragment('section-wishes')->links() }}
                                </div>
                            @endif
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'gallery')
                <!-- 9. GALERI GESER HORIZONTAL + LIGHTBOX + CERITA CINTA -->
                <section id="section-gallery" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="my-auto w-full">
                        @if (count($content['stories']) > 0)
                            <div class="mb-8">
                                <div class="mb-4 text-center">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Perjalanan Kami</p>
                                    <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Kisah Cinta</h2>
                                </div>
                                <div class="space-y-3">
                                    @foreach ($content['stories'] as $story)
                                        <div class="theme-surface p-4 shadow-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <h3 class="font-heading text-base font-bold theme-primary-text">{{ $story['title'] ?? '' }}</h3>
                                                @if (! empty($story['date']))
                                                    <span class="text-[11px] font-medium theme-muted-text">{{ $story['date'] }}</span>
                                                @endif
                                            </div>
                                            @if (! empty($story['description']))
                                                <p class="mt-1.5 text-xs leading-relaxed theme-muted-text">{{ $story['description'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($galleryMedia->isNotEmpty())
                            <div class="mb-4 text-center">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Momen Berharga</p>
                                <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Galeri Foto</h2>
                            </div>

                            <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2">
                                @foreach ($galleryMedia as $idx => $photo)
                                    <button
                                        type="button"
                                        @click="openLightbox({{ $idx }})"
                                        class="w-64 shrink-0 snap-center overflow-hidden rounded-2xl shadow-sm focus:outline-none"
                                    >
                                        <img
                                            src="{{ $photo->thumbnailUrl() }}"
                                            srcset="{{ $photo->thumbnailUrl() }} 768w, {{ $photo->url() }} 1600w"
                                            sizes="256px"
                                            alt="{{ $photo->caption ?? $photo->title ?? 'Foto Galeri' }}"
                                            loading="lazy"
                                            class="h-44 w-full object-cover"
                                        />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'gift')
                <!-- 10. HADIAH: KARTU REKENING + OPSIONAL QRIS -->
                <section id="section-gift" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="my-auto w-full">
                        <div class="mb-5">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Tanda Kasih</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Hadiah Digital</h2>
                        </div>

                        <div class="space-y-3">
                            @foreach ($content['bank_accounts'] as $acc)
                                <div class="theme-surface p-5 shadow-sm">
                                    <p class="text-xs font-bold uppercase tracking-wider theme-muted-text">{{ $acc['bank'] ?? 'Bank' }}</p>
                                    <p class="mt-1 font-mono text-lg font-bold tracking-wider">{{ $acc['account_number'] ?? '' }}</p>
                                    <p class="mt-0.5 text-xs theme-muted-text">a.n. {{ $acc['account_name'] ?? '' }}</p>
                                    <button
                                        type="button"
                                        @click="copyBank(@js($acc['account_number'] ?? ''), @js($acc['bank'] ?? 'Rekening'))"
                                        class="theme-primary-btn mt-3 inline-flex items-center rounded-full px-4 py-1.5 text-xs font-semibold"
                                    >
                                        Salin Nomor Rekening
                                    </button>
                                </div>
                            @endforeach

                            @if ($qrisMedia)
                                <div class="theme-surface p-5 shadow-sm">
                                    <p class="text-xs font-bold uppercase tracking-wider theme-muted-text">QRIS</p>
                                    <img
                                        src="{{ $qrisMedia->thumbnailUrl() }}"
                                        alt="QRIS Hadiah"
                                        loading="lazy"
                                        class="mx-auto mt-3 h-48 w-48 rounded-xl object-contain"
                                    />
                                </div>
                            @endif
                        </div>
                    </div>
                    @include('invitations.partials.next-section-cue', ['nextSectionKey' => $nextSectionKey, 'nextArrowClass' => $nextArrowClass])
                </section>

            @elseif ($sKey === 'closing')
                <!-- 11. PENUTUP -->
                <section id="section-closing" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $bgStyle }}">
                    <div aria-hidden="true"></div>
                    <div class="theme-surface my-auto p-7 shadow-sm">
                        <p class="text-xs leading-relaxed theme-muted-text">{{ $content['closing_text'] }}</p>
                        <h2 class="mt-5 font-heading text-2xl sm:text-3xl font-bold theme-primary-text">{{ $content['couple_title'] }}</h2>
                        <p class="mt-6 text-[11px] theme-muted-text">
                            Dikelola oleh {{ $event->organization?->name ?? 'EO' }}
                        </p>
                    </div>
                    <div class="pt-6 text-center">
                        <a
                            href="#section-{{ $sections[0]['key'] ?? 'cover' }}"
                            @click.prevent="scrollToSectionById('section-{{ $sections[0]['key'] ?? 'cover' }}')"
                            class="inline-flex flex-col items-center gap-1 text-[10px] font-semibold uppercase tracking-[0.24em] {{ $nextArrowClass }}"
                        >
                            <span aria-hidden="true">&uarr;</span>
                            <span>Kembali ke Atas</span>
                        </a>
                    </div>
                </section>
            @endif
        @endforeach
        </div>

        <!-- Lightbox Modal -->
        <div
            x-cloak
            x-show="lightboxOpen"
            @keydown.escape.window="lightboxOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
        >
            <button type="button" @click="lightboxOpen = false" class="absolute right-4 top-4 rounded-full bg-white/15 px-3 py-1.5 text-sm font-bold text-white">&times; Tutup</button>
            <div class="max-w-md text-center" x-show="gallery[lightboxIndex]">
                <img :src="gallery[lightboxIndex]?.url" class="max-h-[75vh] w-full rounded-2xl object-contain" alt="Foto" />
                <p class="mt-3 text-xs text-white/80" x-text="gallery[lightboxIndex]?.caption"></p>
                <div class="mt-3 flex justify-center gap-3" x-show="gallery.length > 1">
                    <button type="button" @click="lightboxIndex = (lightboxIndex - 1 + gallery.length) % gallery.length" class="rounded-full bg-white/20 px-4 py-1.5 text-xs text-white">&larr; Sebelumnya</button>
                    <button type="button" @click="lightboxIndex = (lightboxIndex + 1) % gallery.length" class="rounded-full bg-white/20 px-4 py-1.5 text-xs text-white">Berikutnya &rarr;</button>
                </div>
            </div>
        </div>

        <!-- Copy Toast -->
        <div
            x-cloak
            x-show="toastMessage !== ''"
            x-transition
            class="fixed bottom-16 left-1/2 z-50 -translate-x-1/2 rounded-full bg-slate-900 px-4 py-2 text-xs font-semibold text-white shadow-lg"
            x-text="toastMessage"
        ></div>
    </div>

    <script>
        function publicInvitation({ eventId, initiallyOpened, countdownTarget, tracks, gallery }) {
            return {
                opened: Boolean(initiallyOpened),
                tracks: tracks,
                selectedTrackId: tracks[0]?.id ?? null,
                audio: null,
                playing: false,
                gallery: gallery,
                lightboxOpen: false,
                lightboxIndex: 0,
                toastMessage: '',
                countdown: { days: 0, hours: 0, minutes: 0, seconds: 0 },
                wheelLockUntil: 0,
                lastWheelAt: 0,
                gestureCooling: false,
                gestureResetTimer: null,
                snapRestoreTimer: null,

                init() {
                    this.restoreMusicPreference();
                    this.startCountdown();
                    window.addEventListener('wheel', (e) => this.handleWheel(e), { passive: false });
                    if (this.opened && window.location.hash) {
                        const target = document.querySelector(window.location.hash);
                        const scroller = this.$refs.pageScroller;
                        if (target && scroller) {
                            this.$nextTick(() => {
                                scroller.scrollTo({ top: target.offsetTop, behavior: 'instant' });
                            });
                        }
                    }
                },

                scrollToSectionById(id) {
                    const target = document.getElementById(id);
                    if (target) {
                        this.scrollToElement(target);
                    }
                },

                scrollToElement(el) {
                    const scroller = this.$refs.pageScroller;
                    if (!scroller || !el) return;

                    clearTimeout(this.snapRestoreTimer);
                    scroller.style.scrollSnapType = 'none';
                    scroller.scrollTo({ top: el.offsetTop, behavior: 'smooth' });
                    this.snapRestoreTimer = setTimeout(() => {
                        scroller.style.scrollSnapType = '';
                    }, 580);
                },

                findCurrentSectionIndex(sections, viewTop, viewHeight) {
                    const mid = viewTop + viewHeight * 0.45;
                    for (let i = sections.length - 1; i >= 0; i--) {
                        if (sections[i].offsetTop <= mid) {
                            return i;
                        }
                    }
                    return 0;
                },

                resolveAdjacentSection(dir) {
                    const scroller = this.$refs.pageScroller;
                    if (!scroller) return null;

                    const sections = Array.from(scroller.querySelectorAll('[data-page-section="true"]'));
                    if (sections.length === 0) return null;

                    const viewTop = scroller.scrollTop;
                    const viewBottom = viewTop + scroller.clientHeight;
                    const currentIdx = this.findCurrentSectionIndex(sections, viewTop, scroller.clientHeight);
                    const activeSec = sections[currentIdx];

                    if (activeSec) {
                        const secTop = activeSec.offsetTop;
                        const secBottom = secTop + activeSec.offsetHeight;
                        const tolerance = 12;

                        // Jika section lebih tinggi dari layar dan belum mentok atas/bawah section tsb,
                        // biarkan scroll natural di dalam section sebelum berpindah ke section lain.
                        if (dir > 0 && secBottom - viewBottom > tolerance) return { atBoundary: false, target: null };
                        if (dir < 0 && viewTop - secTop > tolerance) return { atBoundary: false, target: null };
                    }

                    const targetIdx = Math.max(0, Math.min(sections.length - 1, currentIdx + dir));

                    return {
                        atBoundary: true,
                        target: targetIdx !== currentIdx ? sections[targetIdx] : null,
                    };
                },

                handleWheel(e) {
                    if (!this.opened || this.lightboxOpen) return;
                    if (Math.abs(e.deltaX) > Math.abs(e.deltaY) || Math.abs(e.deltaY) < 4) return;

                    const tag = e.target?.tagName;
                    if (tag === 'TEXTAREA' || tag === 'SELECT') return;
                    if (e.target?.closest('.overflow-x-auto')) return;

                    const step = this.resolveAdjacentSection(e.deltaY > 0 ? 1 : -1);
                    if (!step || !step.atBoundary) return;

                    e.preventDefault();

                    const now = performance.now();
                    const gap = now - this.lastWheelAt;
                    this.lastWheelAt = now;

                    if (this.gestureCooling && gap < 140) {
                        clearTimeout(this.gestureResetTimer);
                        this.gestureResetTimer = setTimeout(() => {
                            this.gestureCooling = false;
                        }, 180);
                        return;
                    }

                    if (now < this.wheelLockUntil || !step.target) {
                        return;
                    }

                    this.wheelLockUntil = now + 560;
                    this.gestureCooling = true;
                    clearTimeout(this.gestureResetTimer);
                    this.gestureResetTimer = setTimeout(() => {
                        this.gestureCooling = false;
                    }, 180);

                    this.scrollToElement(step.target);
                },

                handleKey(e) {
                    if (!this.opened || this.lightboxOpen) return;
                    const tag = document.activeElement?.tagName;
                    if (['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(tag)) return;
                    if (!['ArrowDown', 'PageDown', 'ArrowUp', 'PageUp'].includes(e.key)) return;

                    const dir = (e.key === 'ArrowDown' || e.key === 'PageDown') ? 1 : -1;
                    const step = this.resolveAdjacentSection(dir);
                    if (!step || !step.atBoundary) return;

                    e.preventDefault();
                    if (step.target) {
                        this.scrollToElement(step.target);
                    }
                },

                restoreMusicPreference() {
                    try {
                        const savedTrack = localStorage.getItem('inv_track_' + eventId);
                        if (savedTrack && this.tracks.some(t => String(t.id) === String(savedTrack))) {
                            this.selectedTrackId = Number(savedTrack);
                        }
                    } catch (e) {}
                },

                saveMusicPreference() {
                    try {
                        if (this.selectedTrackId !== null) {
                            localStorage.setItem('inv_track_' + eventId, String(this.selectedTrackId));
                        }
                        localStorage.setItem('inv_muted_' + eventId, this.playing ? '0' : '1');
                    } catch (e) {}
                },

                openInvitation() {
                    this.opened = true;
                    if (this.tracks.length > 0) {
                        let shouldAutoplay = true;
                        try {
                            shouldAutoplay = localStorage.getItem('inv_muted_' + eventId) !== '1';
                        } catch (e) {}
                        if (shouldAutoplay) {
                            this.playCurrentTrack();
                        }
                    }
                    if (window.innerWidth >= 1024) {
                        if (this.$refs.pageScroller) {
                            this.$refs.pageScroller.scrollTo({ top: 0, behavior: 'instant' });
                        }
                        return;
                    }

                    const nextEl = document.getElementById('section-cover')?.nextElementSibling
                        || document.getElementById('section-quote')
                        || document.getElementById('section-events');
                    if (nextEl) {
                        setTimeout(() => this.scrollToElement(nextEl), 120);
                    }
                },

                currentTrack() {
                    return this.tracks.find(t => t.id === this.selectedTrackId) || this.tracks[0] || null;
                },

                currentTrackTitle() {
                    return this.currentTrack()?.title || 'Musik';
                },

                playCurrentTrack() {
                    const track = this.currentTrack();
                    if (!track) return;
                    if (!this.audio) {
                        this.audio = new Audio();
                        this.audio.loop = true;
                    }
                    if (this.audio.src !== track.url) {
                        this.audio.src = track.url;
                    }
                    this.audio.play().then(() => {
                        this.playing = true;
                        this.saveMusicPreference();
                    }).catch(() => {
                        this.playing = false;
                    });
                },

                toggleMusic() {
                    if (!this.audio || !this.playing) {
                        this.playCurrentTrack();
                    } else {
                        this.audio.pause();
                        this.playing = false;
                        this.saveMusicPreference();
                    }
                },

                switchTrack() {
                    this.saveMusicPreference();
                    if (this.playing) {
                        this.playCurrentTrack();
                    }
                },

                startCountdown() {
                    if (!countdownTarget) return;
                    const targetMs = new Date(countdownTarget).getTime();
                    const tick = () => {
                        const diff = Math.max(0, targetMs - Date.now());
                        this.countdown = {
                            days: Math.floor(diff / 86400000),
                            hours: Math.floor((diff % 86400000) / 3600000),
                            minutes: Math.floor((diff % 3600000) / 60000),
                            seconds: Math.floor((diff % 60000) / 1000),
                        };
                    };
                    tick();
                    setInterval(tick, 1000);
                },

                openLightbox(idx) {
                    this.lightboxIndex = idx;
                    this.lightboxOpen = true;
                },

                async copyBank(number, bank) {
                    try {
                        await navigator.clipboard.writeText(number);
                        this.showToast(`Nomor ${bank} (${number}) disalin`);
                    } catch (e) {
                        this.showToast('Gagal menyalin nomor rekening');
                    }
                },

                showToast(msg) {
                    this.toastMessage = msg;
                    setTimeout(() => { this.toastMessage = ''; }, 2400);
                },
            };
        }
    </script>
</body>
</html>
