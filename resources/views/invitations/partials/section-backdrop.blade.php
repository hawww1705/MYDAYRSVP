@php
    $media = $media ?? null;
    $isAnimated = (bool) ($isAnimated ?? false);
    $isCover = (bool) ($isCover ?? false);
    $bgSlideshow = (bool) ($bgSlideshow ?? false);
    $galleryUrls = is_array($galleryUrls ?? null) ? $galleryUrls : [];
    $sectionOffset = (int) ($sectionOffset ?? 0);

    $overlayStyle = $isCover
        ? 'background-image: linear-gradient(180deg, rgba(0,0,0,0.45) 0%, var(--color-overlay) 55%, rgba(0,0,0,0.58) 100%);'
        : 'background: linear-gradient(var(--color-overlay), var(--color-overlay));';

    $slides = [];
    if ($bgSlideshow && (! $media || ! $media->isVideo())) {
        if ($media && ! $media->isVideo()) {
            $slides[] = $media->url();
        }
        foreach ($galleryUrls as $gUrl) {
            if (is_string($gUrl) && $gUrl !== '' && ! in_array($gUrl, $slides, true)) {
                $slides[] = $gUrl;
            }
        }
    }
@endphp

@if ($media && $media->isVideo())
    <video
        autoplay
        muted
        loop
        playsinline
        preload="metadata"
        class="pointer-events-none absolute inset-0 h-full w-full object-cover {{ $isAnimated ? 'inv-bg-video' : '' }}"
        aria-hidden="true"
    >
        <source src="{{ $media->url() }}" type="{{ $media->mime_type ?: 'video/mp4' }}">
    </video>
    <div class="pointer-events-none absolute inset-0" style="{{ $overlayStyle }}" aria-hidden="true"></div>

@elseif (count($slides) > 1)
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        @foreach ($slides as $slideIdx => $slideUrl)
            <div
                class="inv-bg-slide absolute inset-0 bg-cover bg-center transition-all duration-[1400ms] ease-in-out"
                :class="((bgSlideIndex + {{ $sectionOffset }}) % {{ count($slides) }}) === {{ $slideIdx }} ? 'opacity-100 scale-105' : 'opacity-0 scale-100'"
                style="background-image: url('{{ e($slideUrl) }}');"
            ></div>
        @endforeach
        <div class="pointer-events-none absolute inset-0" style="{{ $overlayStyle }}"></div>
    </div>

@elseif ($media)
    @php
        $singleStyle = $isCover
            ? "background-image: linear-gradient(180deg, rgba(0,0,0,0.45) 0%, var(--color-overlay) 55%, rgba(0,0,0,0.58) 100%), url('".e($media->url())."'); background-size: cover; background-position: center;"
            : "background-image: linear-gradient(var(--color-overlay), var(--color-overlay)), url('".e($media->url())."'); background-size: cover; background-position: center;";
    @endphp
    <div class="{{ $isAnimated ? 'inv-bg-kenburns' : '' }} pointer-events-none absolute inset-0 bg-cover bg-center" style="{{ $singleStyle }}" aria-hidden="true"></div>

@elseif ($isCover)
    <div
        class="{{ $isAnimated ? 'inv-bg-kenburns' : '' }} pointer-events-none absolute inset-0"
        style="background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(155deg, var(--color-primary), var(--color-accent));"
        aria-hidden="true"
    ></div>
@endif
