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
@php
    $isAnimated = (bool) ($isAnimated ?? $event->isAnimatedInvitation());
    $invitationMode = $invitationMode ?? $event->invitationModeValue();
    $animationTemplateValue = isset($animationTemplate)
        ? ($animationTemplate instanceof \App\Enums\AnimationTemplate ? $animationTemplate->value : (string) $animationTemplate)
        : $event->animationTemplateValue();
    $animSettings = $animationSettings ?? $event->resolvedAnimationSettings();
    $slideTransition = $isAnimated ? ($animSettings['slide_transition'] ?? 'fade') : 'slide';
    $autoPlaySeconds = $isAnimated ? (int) ($animSettings['auto_play_seconds'] ?? 0) : 0;
    $bgSlideshow = $isAnimated && ! empty($animSettings['bg_slideshow']);
    $bgSlideshowSeconds = max(3, (int) ($animSettings['bg_slideshow_seconds'] ?? 5));
    $textEffect = $isAnimated ? ($animSettings['text_effect'] ?? 'elegance') : 'elegance';
    $textSpeed = $isAnimated ? ($animSettings['text_speed'] ?? 'normal') : 'normal';
    $portraitFrameClass = match ($animationTemplateValue) {
        'coquette-sketch' => 'inv-coquette-frame',
        'fairytale-chateau' => 'inv-rococo-frame',
        'retro-pastel-pop' => 'inv-stamp-frame',
        default => 'inv-arch-frame',
    };
    $portraitClipClass = match ($animationTemplateValue) {
        'retro-pastel-pop' => 'rounded-md',
        'fairytale-chateau' => 'rounded-t-[128px] rounded-b-[1.6rem]',
        default => 'rounded-t-[124px] rounded-b-xl',
    };
@endphp
<body
    class="invitation-root antialiased {{ $isAnimated ? 'inv-animated inv-tpl-'.$animationTemplateValue.' inv-fx-'.$textEffect.' inv-speed-'.$textSpeed.' inv-trans-'.$slideTransition : 'inv-standard' }}"
    data-invitation-mode="{{ $invitationMode }}"
    @if ($isAnimated)
        data-animation-template="{{ $animationTemplateValue }}"
        data-text-effect="{{ $textEffect }}"
        data-text-speed="{{ $textSpeed }}"
        data-slide-transition="{{ $slideTransition }}"
        data-auto-play-seconds="{{ $autoPlaySeconds }}"
        data-bg-slideshow="{{ $bgSlideshow ? 'true' : 'false' }}"
    @endif
>
    @php
        $coverMedia = $mediaGrouped['cover'];
        $groomMedia = $mediaGrouped['groom'];
        $brideMedia = $mediaGrouped['bride'];
        $qrisMedia = $mediaGrouped['qris'];
        $galleryMedia = $mediaGrouped['gallery'];
        $backgrounds = $mediaGrouped['backgrounds'];
        $galleryUrls = $galleryMedia->map(fn ($g) => $g->url())->values()->all();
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
        $leftHasMediaView = $isAnimated || ($leftShowcaseMedia && $leftShowcaseMedia->isVideo()) || $bgSlideshow;
        $leftShowcaseStyle = ($leftShowcaseMedia && ! $leftShowcaseMedia->isVideo())
            ? "background-image: linear-gradient(180deg, rgba(0,0,0,0.45) 0%, var(--color-overlay) 55%, rgba(0,0,0,0.58) 100%), url('".e($leftShowcaseMedia->url())."'); background-size: cover; background-position: center;"
            : 'background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(155deg, var(--color-primary), var(--color-accent));';
    @endphp

    <div
        x-data="publicInvitation({
            eventId: {{ $event->id }},
            initiallyOpened: {{ (! $hasCoverSection || session('rsvp_success') || $errors->any() || request()->has('wish_page')) ? 'true' : 'false' }},
            isAnimated: {{ $isAnimated ? 'true' : 'false' }},
            slideTransition: @js($slideTransition),
            autoPlaySeconds: {{ $autoPlaySeconds }},
            bgSlideshow: {{ $bgSlideshow ? 'true' : 'false' }},
            bgSlideshowSeconds: {{ $bgSlideshowSeconds }},
            bgSlideTotal: {{ max(1, count($galleryUrls)) }},
            textEffect: @js($textEffect),
            textSpeed: @js($textSpeed),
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
            x-transition.opacity.duration.700ms
            class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:right-[460px] lg:z-20 lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-14 text-white overflow-hidden {{ $isAnimated ? 'inv-aside-active' : '' }}"
            @if (! $leftHasMediaView) style="{{ $leftShowcaseStyle }}" @endif
        >
            @if ($leftHasMediaView)
                @include('invitations.partials.section-backdrop', [
                    'media' => $leftShowcaseMedia,
                    'isAnimated' => $isAnimated,
                    'isCover' => true,
                    'bgSlideshow' => $bgSlideshow,
                    'galleryUrls' => $galleryUrls,
                    'sectionOffset' => 0,
                ])
            @endif
            @if ($isAnimated)
                @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                @include('invitations.partials.animated-ornaments', ['type' => 'cover-arch', 'template' => $animationTemplateValue])
                @include('invitations.partials.animated-ornaments', ['type' => 'petals', 'template' => $animationTemplateValue])
                @include('invitations.partials.animated-ornaments', ['type' => 'butterflies', 'template' => $animationTemplateValue])
            @endif
            <div class="relative z-20 max-w-xl {{ $isAnimated ? 'px-10 pt-8 drop-shadow-[0_2px_12px_rgba(0,0,0,0.65)]' : '' }}">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-white/90">
                    Undangan Pernikahan
                </p>
                <h2 class="mt-2 font-heading text-5xl xl:text-6xl font-bold leading-tight text-white drop-shadow-md">
                    {{ $content['couple_title'] }}
                </h2>
                @if ($event->event_date)
                    <p class="mt-3 text-sm tracking-wide text-white/90">
                        {{ $event->event_date->translatedFormat('l, d F Y') }}
                    </p>
                @endif
            </div>

            <div class="relative z-20 pb-14 text-xs text-white/85 space-y-1 {{ $isAnimated ? 'px-10 pb-20 drop-shadow-[0_2px_10px_rgba(0,0,0,0.7)]' : '' }}">
                @if ($content['hashtag'])
                    <p class="font-semibold tracking-wider text-white/90">{{ $content['hashtag'] }}</p>
                @endif
                @if ($event->venue)
                    <p>{{ $event->venue }}</p>
                @endif
            </div>
        </aside>

        @if ($isAnimated)
            <!-- Ambient Falling Rose Petals, Bokeh & Flapping Butterflies (hanya pada Mode Animasi) -->
            <div
                x-cloak
                x-show="opened"
                class="pointer-events-none fixed inset-y-0 left-1/2 z-30 w-full max-w-[460px] -translate-x-1/2 overflow-hidden lg:left-auto lg:right-0 lg:w-[460px] lg:max-w-none lg:translate-x-0"
                aria-hidden="true"
            >
                @include('invitations.partials.animated-ornaments', ['type' => 'petals', 'template' => $animationTemplateValue])
                @include('invitations.partials.animated-ornaments', ['type' => 'butterflies', 'template' => $animationTemplateValue])
            </div>

            <!-- Crossfade Veil & Kontrol Jeda Auto-Play Slideshow -->
            <div
                class="inv-slide-veil lg:left-auto lg:w-[460px]"
                :class="transitionVeil ? 'is-flashing' : ''"
                aria-hidden="true"
            ></div>
            <template x-if="opened && autoPlaySeconds > 0">
                <button
                    type="button"
                    @click="toggleAutoPlay()"
                    class="fixed bottom-4 right-4 z-40 rounded-full border border-white/25 px-3 py-1.5 text-[11px] font-semibold text-white shadow-lg backdrop-blur-md transition hover:opacity-95"
                    style="background-color: var(--color-overlay);"
                >
                    <span x-text="autoPlayPaused ? '▶ Putar Slide' : '❚❚ Jeda Slide'"></span>
                </button>
            </template>
        @endif

        <!-- Floating Music Player (Vinyl Record berputar + not musik melayang untuk Mode Animasi; Pill ringkas untuk Mode Standard) -->
        <template x-if="opened && tracks.length > 0">
            @if ($isAnimated)
                <div class="fixed bottom-4 left-4 lg:bottom-6 lg:left-6 z-40 flex items-center gap-2.5">
                    <div class="relative">
                        <template x-if="playing">
                            <div class="pointer-events-none" aria-hidden="true">
                                <span class="inv-music-note" style="--note-x: -10px; animation-delay: 0s;">♪</span>
                                <span class="inv-music-note" style="--note-x: 12px; animation-delay: 0.9s;">♫</span>
                                <span class="inv-music-note" style="--note-x: -2px; animation-delay: 1.8s;">♩</span>
                            </div>
                        </template>
                        <button
                            type="button"
                            @click="toggleMusic()"
                            :class="playing ? 'is-playing' : ''"
                            class="inv-vinyl-shell group relative flex h-12 w-12 items-center justify-center rounded-full border border-white/40 bg-black/80 p-0.5 shadow-xl transition hover:scale-105 focus:outline-none"
                            :aria-label="playing ? 'Jeda musik' : 'Putar musik'"
                            :title="currentTrackTitle()"
                        >
                            <span
                                :class="playing ? 'is-playing' : ''"
                                class="inv-vinyl-disc flex h-full w-full items-center justify-center rounded-full"
                            >
                                <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-white/95 text-[8px] font-bold text-slate-900 shadow-xs" x-text="playing ? '❚❚' : '▶'"></span>
                            </span>
                        </button>
                    </div>
                    <template x-if="tracks.length > 1">
                        <div class="max-w-[140px] rounded-full border border-white/25 px-3 py-1.5 text-xs text-white shadow-lg backdrop-blur-md" style="background-color: var(--color-overlay);">
                            <select
                                x-model.number="selectedTrackId"
                                @change="switchTrack()"
                                class="w-full truncate border-0 bg-transparent p-0 text-xs font-medium text-white focus:ring-0"
                            >
                                <template x-for="track in tracks" :key="track.id">
                                    <option :value="track.id" class="text-slate-900" x-text="track.title"></option>
                                </template>
                            </select>
                        </div>
                    </template>
                </div>
            @else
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
            @endif
        </template>

        <!-- Kolom Konten Undangan (Fullscreen sebelum dibuka; kolom kanan 460px scroll snap ketat per halaman setelah dibuka) -->
        <div
            x-ref="pageScroller"
            :class="opened
                ? 'relative mx-auto h-screen h-dvh w-full max-w-[460px] overflow-y-auto overscroll-y-contain snap-y snap-mandatory scroll-smooth shadow-2xl lg:mx-0 lg:ml-auto lg:w-[460px] lg:max-w-none'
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
                $bgMedia = $backgrounds->get($sKey);
                $bgIsVideo = $bgMedia && $bgMedia->isVideo();
                $bgStyle = ($bgMedia && ! $bgIsVideo)
                    ? "background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('".e($bgMedia->url())."'); background-size: cover; background-position: center;"
                    : '';
                $hasSlideMedia = $isAnimated && $bgSlideshow && (count($galleryUrls) > 1 || ($bgMedia && ! $bgIsVideo && count($galleryUrls) > 0 && ! in_array($bgMedia->url(), $galleryUrls, true)));
                $sectionHasBackdrop = ($bgMedia !== null && ($isAnimated || $bgIsVideo)) || $hasSlideMedia;
                $sectionInlineStyle = ($isAnimated || $bgIsVideo || $hasSlideMedia) ? '' : $bgStyle;
                $pageSectionClass = 'relative flex min-h-full min-h-dvh w-full snap-start snap-always flex-col justify-center px-6 py-12'.(($isAnimated || $bgIsVideo) ? ' overflow-hidden' : '');
                $cardBaseClass = 'theme-surface my-auto shadow-sm relative '.($isAnimated ? 'inv-card-elevated z-20' : 'z-10');
                $ornamentTone = ($bgMedia || $hasSlideMedia) ? 'light' : 'accent';
                $coverSlotMedia = $coverMedia ?? $backgrounds->get('cover');
                $coverIsVideo = $coverSlotMedia && $coverSlotMedia->isVideo();
                $coverHasBackdrop = $isAnimated || $coverIsVideo || $bgSlideshow;
                $coverBgStyle = ($coverMedia && ! $coverMedia->isVideo())
                    ? "background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('".e($coverMedia->url())."'); background-size: cover; background-position: center;"
                    : ($bgStyle ?: 'background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(155deg, var(--color-primary), var(--color-accent));');
            @endphp

            @if ($sKey === 'cover')
                <!-- 1. COVER (Fullscreen sebelum dibuka; tirai floral terbuka & hilang setelah masuk isi) -->
                <section
                    id="section-cover"
                    x-show="!opened"
                    @if ($isAnimated)
                        x-transition:leave="transition duration-[850ms] ease-out"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        :class="opened ? 'is-parting' : ''"
                    @endif
                    :data-page-section="opened ? null : 'true'"
                    data-page-section="true"
                    class="{{ $isAnimated
                        ? 'inv-cover-stage fixed inset-0 z-30 flex min-h-full min-h-dvh w-full flex-col items-center justify-between px-6 py-12 text-center text-white overflow-hidden'
                        : 'relative flex min-h-full min-h-dvh w-full snap-start snap-always flex-col items-center justify-between px-6 py-12 text-center text-white overflow-hidden' }}"
                    @if (! $coverHasBackdrop) style="{{ $coverBgStyle }}" @endif
                >
                    @if ($coverHasBackdrop)
                        @include('invitations.partials.section-backdrop', [
                            'media' => $coverSlotMedia,
                            'isAnimated' => $isAnimated,
                            'isCover' => true,
                            'bgSlideshow' => $bgSlideshow,
                            'galleryUrls' => $galleryUrls,
                            'sectionOffset' => 0,
                        ])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                        @include('invitations.partials.animated-ornaments', ['type' => 'cover-arch', 'template' => $animationTemplateValue])
                        @include('invitations.partials.animated-ornaments', ['type' => 'petals', 'template' => $animationTemplateValue])
                        @include('invitations.partials.animated-ornaments', ['type' => 'butterflies', 'template' => $animationTemplateValue])
                    @endif

                    <div class="relative z-20 pt-8" data-anim="fade-down">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.28em] opacity-90 drop-shadow-xs">Undangan Pernikahan</p>
                        @if ($content['monogram'])
                            <div class="relative mx-auto mt-4 inline-flex h-[4.5rem] w-[4.5rem] items-center justify-center">
                                @if ($isAnimated)
                                    <span class="inv-monogram-halo pointer-events-none absolute inset-0 rounded-full border border-dashed border-white/55"></span>
                                @endif
                                <div class="flex h-[3.75rem] w-[3.75rem] items-center justify-center whitespace-nowrap rounded-full border border-white/50 font-heading text-sm font-bold {{ $isAnimated ? 'inv-float-gentle bg-white/15 backdrop-blur-xs shadow-lg' : '' }}">
                                    {{ $content['monogram'] }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="relative z-20 my-8 max-w-2xl space-y-3" data-anim="title-reveal" data-anim-delay="200">
                        <h1
                            :class="opened ? 'font-heading text-4xl font-bold leading-tight tracking-wide sm:text-5xl' : 'font-heading text-4xl font-bold leading-tight tracking-wide sm:text-5xl lg:text-6xl'"
                            class="font-heading text-4xl font-bold leading-tight tracking-wide drop-shadow-md sm:text-5xl"
                        >
                            {{ $content['couple_title'] }}
                        </h1>
                        @if ($isAnimated)
                            @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'light', 'template' => $animationTemplateValue])
                        @endif
                        <p class="text-sm opacity-95 drop-shadow-xs">
                            {{ $event->event_date?->translatedFormat('l, d F Y') }}
                        </p>
                    </div>

                    <div class="relative z-20 mb-4 w-full max-w-xs" data-anim="fade-up" data-anim-delay="420">
                        <div x-show="!opened" class="space-y-4 rounded-2xl border border-white/30 bg-black/35 p-5 shadow-2xl backdrop-blur-md">
                            <p class="text-xs uppercase tracking-widest opacity-85">Kepada Yth.</p>
                            <p class="font-heading text-xl font-semibold">
                                {{ $guest ? $guest->name : 'Bapak/Ibu/Saudara/i' }}
                            </p>
                            @if ($guest && $guest->category)
                                <p class="text-[11px] opacity-85">{{ $guest->category }} &middot; Alokasi {{ $guest->pax_allocated }} orang</p>
                            @endif
                            <button
                                type="button"
                                @click="openInvitation()"
                                class="theme-primary-btn inline-flex w-full items-center justify-center gap-2 rounded-full px-5 py-3 text-sm font-semibold shadow-lg transition hover:scale-[1.02] hover:opacity-95 {{ $isAnimated ? 'inv-btn-shimmer' : '' }}"
                            >
                                <span>Buka Undangan</span>
                            </button>
                        </div>
                    </div>
                </section>

            @elseif ($sKey === 'quote')
                <!-- 2. KUTIPAN, MONOGRAM & HASHTAG -->
                <section id="section-quote" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-7 {{ $isAnimated ? 'mx-3 rounded-t-[3.2rem]' : '' }}" style="border: 1px solid color-mix(in srgb, var(--color-accent) 36%, transparent);">
                        @if ($content['monogram'])
                            <div class="relative mx-auto inline-flex h-[4.75rem] min-w-[4.75rem] items-center justify-center px-3.5" data-anim="zoom-in">
                                @if ($isAnimated)
                                    <span class="inv-monogram-halo pointer-events-none absolute inset-0 rounded-full border border-dashed" style="border-color: color-mix(in srgb, var(--color-accent) 78%, var(--color-primary));"></span>
                                @endif
                                <p class="whitespace-nowrap font-heading text-2xl sm:text-3xl font-bold theme-primary-text">{{ $content['monogram'] }}</p>
                            </div>
                        @endif
                        @if ($isAnimated)
                            <div data-anim="fade-up" data-anim-delay="100">
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'accent', 'template' => $animationTemplateValue])
                            </div>
                        @endif
                        @if ($content['quote'])
                            <blockquote class="mt-4 text-sm italic leading-relaxed theme-muted-text" data-anim="fade-up" data-anim-delay="200">
                                &ldquo;{{ $content['quote'] }}&rdquo;
                            </blockquote>
                        @endif
                        @if ($content['quote_source'])
                            <p class="mt-3 text-xs font-semibold theme-primary-text" data-anim="fade-up" data-anim-delay="300">{{ $content['quote_source'] }}</p>
                        @endif
                        @if ($content['hashtag'])
                            <p class="mt-5 inline-block rounded-full px-4 py-1.5 text-xs font-semibold" style="background-color: color-mix(in srgb, var(--color-accent) 22%, transparent); color: var(--color-primary);" data-anim="zoom-in" data-anim-delay="420">
                                {{ $content['hashtag'] }}
                            </p>
                        @endif
                    </div>
                </section>

            @elseif ($sKey === 'groom')
                <!-- 3. MEMPELAI PRIA -->
                <section id="section-groom" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-7 {{ $isAnimated ? 'mx-3 rounded-t-[3.2rem]' : '' }}">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] theme-muted-text" data-anim="fade-down">Mempelai Pria</p>
                        @if ($groomMedia)
                            @if ($isAnimated)
                                <div class="{{ $portraitFrameClass }} mx-auto mt-6" data-anim="zoom-in" data-anim-delay="100">
                                    @include('invitations.partials.animated-ornaments', ['type' => 'frame-topper', 'template' => $animationTemplateValue])
                                    <div class="overflow-hidden {{ $portraitClipClass }}">
                                        <img
                                            src="{{ $groomMedia->thumbnailUrl() }}"
                                            srcset="{{ $groomMedia->thumbnailUrl() }} 768w, {{ $groomMedia->url() }} 1600w"
                                            sizes="(max-width: 460px) 240px, 280px"
                                            alt="{{ $content['groom_full_name'] }}"
                                            loading="lazy"
                                            class="inv-arch-photo h-64 w-52 sm:h-72 sm:w-56 object-cover"
                                        />
                                    </div>
                                </div>
                            @else
                                <img
                                    src="{{ $groomMedia->thumbnailUrl() }}"
                                    srcset="{{ $groomMedia->thumbnailUrl() }} 768w, {{ $groomMedia->url() }} 1600w"
                                    sizes="(max-width: 460px) 240px, 280px"
                                    alt="{{ $content['groom_full_name'] }}"
                                    loading="lazy"
                                    class="mx-auto mt-5 h-64 w-52 sm:h-72 sm:w-56 rounded-t-full rounded-b-2xl object-cover shadow-lg ring-4 ring-white/70"
                                />
                            @endif
                        @endif
                        @if ($isAnimated)
                            <div class="mt-3" data-anim="fade-up" data-anim-delay="200">
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'accent', 'template' => $animationTemplateValue])
                            </div>
                        @endif
                        <h2 class="mt-4 font-heading text-2xl sm:text-3xl font-bold theme-primary-text" data-anim="title-reveal" data-anim-delay="300">{{ $content['groom_full_name'] ?: $event->groom_name }}</h2>
                        @if ($content['groom_parents'])
                            <p class="mt-2.5 text-xs leading-relaxed theme-muted-text" data-anim="fade-up" data-anim-delay="420">{{ $content['groom_parents'] }}</p>
                        @endif
                        @if ($content['groom_instagram'])
                            <a
                                href="https://instagram.com/{{ $content['groom_instagram'] }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs font-semibold theme-primary-text"
                                style="border-color: color-mix(in srgb, var(--color-primary) 35%, transparent);"
                                data-anim="fade-up"
                                data-anim-delay="540"
                            >
                                @if ($isAnimated && $animationTemplateValue === 'retro-pastel-pop')
                                    <span aria-hidden="true">&hearts;</span>
                                @endif
                                <span>{{ '@' . $content['groom_instagram'] }}</span>
                            </a>
                        @endif
                    </div>
                </section>

            @elseif ($sKey === 'bride')
                <!-- 4. MEMPELAI WANITA -->
                <section id="section-bride" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-7 {{ $isAnimated ? 'mx-3 rounded-t-[3.2rem]' : '' }}">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] theme-muted-text" data-anim="fade-down">Mempelai Wanita</p>
                        @if ($brideMedia)
                            @if ($isAnimated)
                                <div class="{{ $portraitFrameClass }} mx-auto mt-6" data-anim="zoom-in" data-anim-delay="100">
                                    @include('invitations.partials.animated-ornaments', ['type' => 'frame-topper', 'template' => $animationTemplateValue])
                                    <div class="overflow-hidden {{ $portraitClipClass }}">
                                        <img
                                            src="{{ $brideMedia->thumbnailUrl() }}"
                                            srcset="{{ $brideMedia->thumbnailUrl() }} 768w, {{ $brideMedia->url() }} 1600w"
                                            sizes="(max-width: 460px) 240px, 280px"
                                            alt="{{ $content['bride_full_name'] }}"
                                            loading="lazy"
                                            class="inv-arch-photo h-64 w-52 sm:h-72 sm:w-56 object-cover"
                                        />
                                    </div>
                                </div>
                            @else
                                <img
                                    src="{{ $brideMedia->thumbnailUrl() }}"
                                    srcset="{{ $brideMedia->thumbnailUrl() }} 768w, {{ $brideMedia->url() }} 1600w"
                                    sizes="(max-width: 460px) 240px, 280px"
                                    alt="{{ $content['bride_full_name'] }}"
                                    loading="lazy"
                                    class="mx-auto mt-5 h-64 w-52 sm:h-72 sm:w-56 rounded-t-full rounded-b-2xl object-cover shadow-lg ring-4 ring-white/70"
                                />
                            @endif
                        @endif
                        @if ($isAnimated)
                            <div class="mt-3" data-anim="fade-up" data-anim-delay="200">
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'accent', 'template' => $animationTemplateValue])
                            </div>
                        @endif
                        <h2 class="mt-4 font-heading text-2xl sm:text-3xl font-bold theme-primary-text" data-anim="title-reveal" data-anim-delay="300">{{ $content['bride_full_name'] ?: $event->bride_name }}</h2>
                        @if ($content['bride_parents'])
                            <p class="mt-2.5 text-xs leading-relaxed theme-muted-text" data-anim="fade-up" data-anim-delay="420">{{ $content['bride_parents'] }}</p>
                        @endif
                        @if ($content['bride_instagram'])
                            <a
                                href="https://instagram.com/{{ $content['bride_instagram'] }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs font-semibold theme-primary-text"
                                style="border-color: color-mix(in srgb, var(--color-primary) 35%, transparent);"
                                data-anim="fade-up"
                                data-anim-delay="540"
                            >
                                @if ($isAnimated && $animationTemplateValue === 'retro-pastel-pop')
                                    <span aria-hidden="true">&hearts;</span>
                                @endif
                                <span>{{ '@' . $content['bride_instagram'] }}</span>
                            </a>
                        @endif
                    </div>
                </section>

            @elseif ($sKey === 'countdown')
                <!-- 5. COUNTDOWN & SIMPAN TANGGAL -->
                <section id="section-countdown" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-6 {{ $isAnimated ? 'mx-3 rounded-t-[3rem]' : '' }}">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text" data-anim="fade-down">Menghitung Hari</p>
                        <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text" data-anim="title-reveal" data-anim-delay="100">Menuju Hari Bahagia</h2>
                        @if ($isAnimated)
                            <div data-anim="fade-up" data-anim-delay="100">
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'accent', 'template' => $animationTemplateValue])
                            </div>
                        @endif
                        <p class="mt-1 text-xs theme-muted-text" data-anim="fade-up" data-anim-delay="200">Zona waktu Asia/Jakarta (WIB)</p>

                        <div class="mt-5 grid {{ ($isAnimated && $animationTemplateValue === 'coquette-sketch') ? 'grid-cols-2 gap-3' : 'grid-cols-4 gap-2' }}">
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);" data-anim="flip-up" data-anim-delay="200">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.days">0</span>
                                <span class="text-[11px] theme-muted-text">Hari</span>
                            </div>
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);" data-anim="flip-up" data-anim-delay="300">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.hours">0</span>
                                <span class="text-[11px] theme-muted-text">Jam</span>
                            </div>
                            <div class="rounded-xl p-3" style="background-color: var(--color-bg);" data-anim="flip-up" data-anim-delay="420">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.minutes">0</span>
                                <span class="text-[11px] theme-muted-text">Menit</span>
                            </div>
                            <div class="rounded-xl p-3 {{ $isAnimated ? 'inv-countdown-sec' : '' }}" style="background-color: var(--color-bg);" data-anim="flip-up" data-anim-delay="540">
                                <span class="block font-heading text-2xl font-bold theme-primary-text" x-text="countdown.seconds">0</span>
                                <span class="text-[11px] theme-muted-text">Detik</span>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col gap-2 sm:flex-row" data-anim="fade-up" data-anim-delay="660">
                            <a
                                href="{{ route('invitations.calendar', $event->slug) }}"
                                class="theme-primary-btn flex-1 rounded-xl px-4 py-2.5 text-xs font-semibold {{ $isAnimated ? 'inv-btn-shimmer' : '' }}"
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
                </section>

            @elseif ($sKey === 'events')
                <!-- 6. RANGKAIAN SESI ACARA -->
                <section id="section-events" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-soft', 'template' => $animationTemplateValue])
                    @endif
                    <div class="my-auto w-full relative {{ $isAnimated ? 'z-20' : 'z-10' }}">
                        <div class="mb-6 text-center" data-anim="fade-down">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Rangkaian Acara</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Waktu &amp; Lokasi</h2>
                            @if ($isAnimated)
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => $ornamentTone, 'template' => $animationTemplateValue])
                            @endif
                        </div>

                        <div class="space-y-4">
                            @foreach ($content['sessions'] as $sessionIdx => $session)
                                <div
                                    class="theme-surface p-5 text-center shadow-sm {{ $isAnimated ? 'inv-card-elevated' : '' }}"
                                    data-anim="{{ $sessionIdx % 2 === 0 ? 'slide-left' : 'slide-right' }}"
                                    data-anim-delay="{{ min(540, 200 + ($sessionIdx * 160)) }}"
                                >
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
                </section>

            @elseif ($sKey === 'rsvp')
                <!-- 7. FORM RSVP & UCAPAN -->
                <section id="section-rsvp" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-soft', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-6" data-anim="fade-up" data-anim-delay="100">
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
                </section>

            @elseif ($sKey === 'wishes')
                <!-- 8. DAFTAR UCAPAN & DOA (Paginasi + Waktu Relatif) -->
                <section id="section-wishes" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-soft', 'template' => $animationTemplateValue])
                    @endif
                    <div class="my-auto w-full relative {{ $isAnimated ? 'z-20' : 'z-10' }}">
                        <div class="mb-5 text-center" data-anim="fade-down">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Doa &amp; Harapan</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Ucapan Tamu</h2>
                        </div>

                        @if ($wishes->isEmpty())
                            <div class="theme-surface p-6 text-center text-xs theme-muted-text shadow-sm {{ $isAnimated ? 'inv-card-elevated' : '' }}" data-anim="fade-up" data-anim-delay="200">
                                Belum ada ucapan yang tercatat.
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($wishes as $wishIdx => $wish)
                                    <div
                                        class="theme-surface p-4 shadow-xs {{ $isAnimated ? 'inv-card-elevated' : '' }}"
                                        data-anim="fade-up"
                                        data-anim-delay="{{ [100, 200, 300, 420][$wishIdx] ?? 420 }}"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold theme-primary-text">{{ $wish->sender_name }}</span>
                                            <span class="text-[11px] theme-muted-text">{{ $wish->created_at?->diffForHumans() }}</span>
                                        </div>
                                        <p class="mt-1.5 text-xs leading-relaxed">{{ $wish->message }}</p>
                                    </div>
                                @endforeach
                            </div>

                            @if ($wishes->hasPages())
                                <div class="mt-4" data-anim="fade-up" data-anim-delay="540">
                                    {{ $wishes->fragment('section-wishes')->links() }}
                                </div>
                            @endif
                        @endif
                    </div>
                </section>

            @elseif ($sKey === 'gallery')
                <!-- 9. GALERI GESER HORIZONTAL + LIGHTBOX + CERITA CINTA -->
                <section id="section-gallery" data-page-section="true" class="{{ $pageSectionClass }}" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-soft', 'template' => $animationTemplateValue])
                    @endif
                    <div class="my-auto w-full relative {{ $isAnimated ? 'z-20' : 'z-10' }}">
                        @if (count($content['stories']) > 0)
                            <div class="mb-8">
                                <div class="mb-4 text-center" data-anim="fade-down">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Perjalanan Kami</p>
                                    <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Kisah Cinta</h2>
                                </div>
                                <div class="space-y-3">
                                    @foreach ($content['stories'] as $storyIdx => $story)
                                        <div
                                            class="theme-surface p-4 shadow-xs {{ $isAnimated ? 'inv-card-elevated' : '' }}"
                                            data-anim="{{ $storyIdx % 2 === 0 ? 'slide-left' : 'slide-right' }}"
                                            data-anim-delay="{{ [100, 200, 300][$storyIdx] ?? 300 }}"
                                        >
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
                            <div class="mb-4 text-center" data-anim="fade-up" data-anim-delay="200">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Momen Berharga</p>
                                <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Galeri Foto</h2>
                            </div>

                            <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2" data-anim="zoom-in" data-anim-delay="300">
                                @foreach ($galleryMedia as $idx => $photo)
                                    <button
                                        type="button"
                                        @click="openLightbox({{ $idx }})"
                                        class="w-64 shrink-0 snap-center overflow-hidden rounded-2xl shadow-sm focus:outline-none {{ $isAnimated ? 'ring-1 ring-white/30 transition hover:scale-[1.02]' : '' }}"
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
                </section>

            @elseif ($sKey === 'gift')
                <!-- 10. HADIAH: KARTU REKENING + OPSIONAL QRIS -->
                <section id="section-gift" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-soft', 'template' => $animationTemplateValue])
                    @endif
                    <div class="my-auto w-full relative {{ $isAnimated ? 'z-20' : 'z-10' }}">
                        <div class="mb-5" data-anim="fade-down">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] theme-muted-text">Tanda Kasih</p>
                            <h2 class="mt-1 font-heading text-2xl font-bold theme-primary-text">Hadiah Digital</h2>
                        </div>

                        <div class="space-y-3">
                            @foreach ($content['bank_accounts'] as $accIdx => $acc)
                                <div
                                    class="theme-surface p-5 shadow-sm {{ $isAnimated ? 'inv-card-elevated' : '' }}"
                                    data-anim="flip-up"
                                    data-anim-delay="{{ [100, 200, 300][$accIdx] ?? 300 }}"
                                >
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
                                <div class="theme-surface p-5 shadow-sm {{ $isAnimated ? 'inv-card-elevated' : '' }}" data-anim="zoom-in" data-anim-delay="420">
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
                </section>

            @elseif ($sKey === 'closing')
                <!-- 11. PENUTUP -->
                <section id="section-closing" data-page-section="true" class="{{ $pageSectionClass }} text-center" style="{{ $sectionInlineStyle }}">
                    @if ($sectionHasBackdrop)
                        @include('invitations.partials.section-backdrop', ['media' => $bgMedia, 'isAnimated' => $isAnimated, 'isCover' => false, 'bgSlideshow' => $bgSlideshow, 'galleryUrls' => $galleryUrls, 'sectionOffset' => $sectionIdx])
                    @endif
                    @if ($isAnimated)
                        @include('invitations.partials.animated-ornaments', ['type' => 'garden-full', 'template' => $animationTemplateValue])
                    @endif
                    <div class="{{ $cardBaseClass }} p-7 {{ $isAnimated ? 'mx-3 rounded-t-[3.2rem]' : '' }}">
                        @if ($isAnimated)
                            <div data-anim="fade-down">
                                @include('invitations.partials.animated-ornaments', ['type' => 'divider', 'tone' => 'accent', 'template' => $animationTemplateValue])
                            </div>
                        @endif
                        <p class="text-xs leading-relaxed theme-muted-text" data-anim="fade-up" data-anim-delay="100">{{ $content['closing_text'] }}</p>
                        <h2 class="mt-5 font-heading text-2xl sm:text-3xl font-bold theme-primary-text" data-anim="zoom-in" data-anim-delay="300">{{ $content['couple_title'] }}</h2>
                        <p class="mt-6 text-[11px] theme-muted-text" data-anim="fade-up" data-anim-delay="420">
                            Dikelola oleh {{ $event->organization?->name ?? 'EO' }}
                        </p>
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
        function publicInvitation({
            eventId,
            initiallyOpened,
            isAnimated = false,
            slideTransition = 'fade',
            autoPlaySeconds = 0,
            bgSlideshow = false,
            bgSlideshowSeconds = 5,
            bgSlideTotal = 1,
            textEffect = 'elegance',
            textSpeed = 'normal',
            countdownTarget,
            tracks,
            gallery,
        }) {
            return {
                opened: Boolean(initiallyOpened),
                isAnimated: Boolean(isAnimated),
                slideTransition: slideTransition || 'fade',
                autoPlaySeconds: Number(autoPlaySeconds) || 0,
                autoPlayPaused: false,
                autoPlayTimer: null,
                bgSlideshow: Boolean(bgSlideshow),
                bgSlideshowSeconds: Math.max(3, Number(bgSlideshowSeconds) || 5),
                bgSlideTotal: Math.max(1, Number(bgSlideTotal) || 1),
                bgSlideIndex: 0,
                bgSlideTimer: null,
                textEffect: textEffect || 'elegance',
                textSpeed: textSpeed || 'normal',
                transitionVeil: false,
                transitionVeilTimer: null,
                prefersReducedMotion: typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                sectionObserver: null,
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
                touchStartY: null,
                touchStartX: null,
                touchNextTarget: null,
                touchPrevTarget: null,
                touchLockUntil: 0,

                init() {
                    this.restoreMusicPreference();
                    this.startCountdown();
                    window.addEventListener('wheel', (e) => this.handleWheel(e), { passive: false });
                    if (this.$refs.pageScroller) {
                        this.$refs.pageScroller.addEventListener('touchstart', (e) => this.handleTouchStart(e), { passive: true });
                        this.$refs.pageScroller.addEventListener('touchend', (e) => this.handleTouchEnd(e), { passive: true });
                    }
                    if (this.opened && window.location.hash) {
                        const target = document.querySelector(window.location.hash);
                        const scroller = this.$refs.pageScroller;
                        if (target && scroller) {
                            this.$nextTick(() => {
                                scroller.scrollTo({ top: target.offsetTop, behavior: 'instant' });
                            });
                        }
                    }
                    if (this.isAnimated) {
                        this.setupSectionAnimations();
                        this.startBgSlideshow();
                        if (this.opened) {
                            this.startAutoPlay();
                        }
                    }
                },

                setupSectionAnimations() {
                    const scroller = this.$refs.pageScroller;
                    if (!scroller) return;

                    const coverEl = document.getElementById('section-cover');
                    if (coverEl && !this.opened) {
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => {
                                this.enterSection(coverEl);
                            });
                        });
                    }

                    if (typeof IntersectionObserver === 'undefined') {
                        scroller.querySelectorAll('[data-page-section]').forEach((el) => this.enterSection(el));
                        return;
                    }

                    if (this.sectionObserver) {
                        this.sectionObserver.disconnect();
                    }

                    this.sectionObserver = new IntersectionObserver(
                        (entries) => {
                            if (!this.opened) return;
                            entries.forEach((entry) => {
                                if (entry.target.id === 'section-cover') return;
                                if (entry.intersectionRatio >= 0.4) {
                                    this.enterSection(entry.target);
                                } else if (entry.intersectionRatio < 0.08) {
                                    this.leaveSection(entry.target);
                                }
                            });
                        },
                        {
                            root: scroller,
                            threshold: [0.05, 0.4, 0.65],
                        }
                    );

                    scroller.querySelectorAll('[data-page-section="true"]').forEach((sectionEl) => {
                        if (sectionEl.id !== 'section-cover') {
                            this.sectionObserver.observe(sectionEl);
                        }
                    });

                    if (this.opened) {
                        this.activateVisibleSection();
                    }
                },

                enterSection(el) {
                    if (!el) return;
                    const alreadyActive = el.classList.contains('is-in-view');
                    el.classList.add('is-in-view');
                    if (!alreadyActive && this.isAnimated && this.textEffect === 'typewriter' && !this.prefersReducedMotion) {
                        this.runSectionTypewriter(el);
                    }
                },

                leaveSection(el) {
                    if (!el) return;
                    el.classList.remove('is-in-view');
                    if (this.isAnimated && this.textEffect === 'typewriter') {
                        this.resetSectionTypewriter(el);
                    }
                },

                runSectionTypewriter(sectionEl) {
                    const speedMap = { fast: 24, normal: 38, slow: 58 };
                    const stepMs = speedMap[this.textSpeed] ?? 38;
                    const targets = Array.from(sectionEl.querySelectorAll('h1, h2, blockquote'))
                        .filter((el) => !el.hasAttribute('x-text') && el.children.length === 0);

                    targets.forEach((el, idx) => {
                        if (typeof el.dataset.twFull === 'undefined') {
                            el.dataset.twFull = (el.textContent || '').trim();
                        }
                        const fullText = el.dataset.twFull;
                        if (!fullText) return;

                        clearTimeout(el._twTimer);
                        el.textContent = '';
                        el.classList.add('inv-tw-caret');

                        let cursor = 0;
                        const tick = () => {
                            cursor += 1;
                            el.textContent = fullText.slice(0, cursor);
                            if (cursor < fullText.length) {
                                el._twTimer = setTimeout(tick, stepMs);
                            } else {
                                el.classList.remove('inv-tw-caret');
                            }
                        };

                        el._twTimer = setTimeout(tick, 120 + (idx * 160));
                    });
                },

                resetSectionTypewriter(sectionEl) {
                    sectionEl.querySelectorAll('h1, h2, blockquote').forEach((el) => {
                        clearTimeout(el._twTimer);
                        el.classList.remove('inv-tw-caret');
                        if (typeof el.dataset.twFull !== 'undefined') {
                            el.textContent = el.dataset.twFull;
                        }
                    });
                },

                activateVisibleSection() {
                    if (!this.isAnimated) return;
                    const scroller = this.$refs.pageScroller;
                    if (!scroller) return;
                    const sections = Array.from(scroller.querySelectorAll('[data-page-section="true"]'))
                        .filter((el) => el.id !== 'section-cover');
                    if (sections.length === 0) return;

                    const idx = this.findCurrentSectionIndex(sections, scroller.scrollTop, scroller.clientHeight || window.innerHeight);
                    const active = sections[idx];
                    if (active) {
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => {
                                this.enterSection(active);
                            });
                        });
                    }
                },

                triggerTransitionVeil() {
                    if (!this.isAnimated || this.slideTransition !== 'fade' || this.prefersReducedMotion) return;
                    this.transitionVeil = true;
                    clearTimeout(this.transitionVeilTimer);
                    this.transitionVeilTimer = setTimeout(() => {
                        this.transitionVeil = false;
                    }, 260);
                },

                startBgSlideshow() {
                    clearInterval(this.bgSlideTimer);
                    if (!this.isAnimated || !this.bgSlideshow || this.bgSlideTotal <= 1) return;
                    this.bgSlideTimer = setInterval(() => {
                        if (!document.hidden) {
                            this.bgSlideIndex = (this.bgSlideIndex + 1) % this.bgSlideTotal;
                        }
                    }, this.bgSlideshowSeconds * 1000);
                },

                startAutoPlay() {
                    clearInterval(this.autoPlayTimer);
                    if (!this.isAnimated || this.autoPlaySeconds <= 0) return;
                    this.autoPlayPaused = false;
                    this.autoPlayTimer = setInterval(() => {
                        if (!this.opened || this.autoPlayPaused || this.lightboxOpen || document.hidden) return;
                        const activeTag = document.activeElement?.tagName;
                        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag)) return;

                        const scroller = this.$refs.pageScroller;
                        if (!scroller) return;
                        const sections = Array.from(scroller.querySelectorAll('[data-page-section="true"]'))
                            .filter((el) => el.id !== 'section-cover');
                        if (sections.length <= 1) return;

                        const currentIdx = this.findCurrentSectionIndex(sections, scroller.scrollTop, scroller.clientHeight || window.innerHeight);
                        const nextIdx = (currentIdx + 1) % sections.length;
                        this.scrollToElement(sections[nextIdx]);
                    }, this.autoPlaySeconds * 1000);
                },

                toggleAutoPlay() {
                    if (this.autoPlaySeconds <= 0) return;
                    if (this.autoPlayPaused) {
                        this.startAutoPlay();
                    } else {
                        this.autoPlayPaused = true;
                    }
                },

                scrollToElement(el) {
                    const scroller = this.$refs.pageScroller;
                    if (!scroller || !el) return;

                    clearTimeout(this.snapRestoreTimer);
                    if (this._onScrollEndCleanup) {
                        this._onScrollEndCleanup();
                    }

                    this.triggerTransitionVeil();

                    const targetTop = el.offsetTop;
                    scroller.style.scrollSnapType = 'none';
                    scroller.scrollTo({ top: targetTop, behavior: 'smooth' });

                    const restoreSnap = () => {
                        clearTimeout(this.snapRestoreTimer);
                        scroller.removeEventListener('scrollend', restoreSnap);
                        this._onScrollEndCleanup = null;
                        if (Math.abs(scroller.scrollTop - targetTop) > 4) {
                            scroller.scrollTo({ top: targetTop, behavior: 'instant' });
                        }
                        scroller.style.scrollSnapType = '';
                        if (this.isAnimated) {
                            this.enterSection(el);
                        }
                    };

                    this._onScrollEndCleanup = () => scroller.removeEventListener('scrollend', restoreSnap);
                    scroller.addEventListener('scrollend', restoreSnap, { once: true });
                    this.snapRestoreTimer = setTimeout(restoreSnap, 700);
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

                    this.wheelLockUntil = now + 420;
                    this.gestureCooling = true;
                    clearTimeout(this.gestureResetTimer);
                    this.gestureResetTimer = setTimeout(() => {
                        this.gestureCooling = false;
                    }, 150);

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

                handleTouchStart(e) {
                    if (!this.opened || this.lightboxOpen || e.touches.length !== 1) return;
                    const tag = e.target?.tagName;
                    if (['INPUT', 'TEXTAREA', 'SELECT', 'OPTION'].includes(tag)) return;
                    if (e.target?.closest('.overflow-x-auto')) return;

                    const downStep = this.resolveAdjacentSection(1);
                    const upStep = this.resolveAdjacentSection(-1);

                    this.touchStartY = e.touches[0].clientY;
                    this.touchStartX = e.touches[0].clientX;
                    this.touchNextTarget = (downStep && downStep.atBoundary) ? downStep.target : null;
                    this.touchPrevTarget = (upStep && upStep.atBoundary) ? upStep.target : null;
                },

                handleTouchEnd(e) {
                    if (this.touchStartY === null || !this.opened || this.lightboxOpen) {
                        this.touchStartY = null;
                        return;
                    }

                    const touch = e.changedTouches?.[0];
                    const dy = touch ? (this.touchStartY - touch.clientY) : 0;
                    const dx = touch ? Math.abs(this.touchStartX - touch.clientX) : 0;
                    const target = dy > 0 ? this.touchNextTarget : this.touchPrevTarget;
                    this.touchStartY = null;
                    this.touchNextTarget = null;
                    this.touchPrevTarget = null;

                    if (Math.abs(dy) < 28 || dx > Math.abs(dy) || !target) return;

                    const now = performance.now();
                    if (now >= this.touchLockUntil) {
                        this.touchLockUntil = now + 450;
                        this.scrollToElement(target);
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

                    this.$nextTick(() => {
                        if (this.$refs.pageScroller) {
                            this.$refs.pageScroller.scrollTo({ top: 0, behavior: 'instant' });
                        }
                        if (this.isAnimated) {
                            this.setupSectionAnimations();
                            this.startBgSlideshow();
                            this.startAutoPlay();
                            setTimeout(() => this.activateVisibleSection(), 160);
                        }
                    });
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
