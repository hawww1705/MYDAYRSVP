@php
    $type = $type ?? 'corners';
    $tone = $tone ?? 'accent';
    $strokeColor = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.72)'
        : 'color-mix(in srgb, var(--color-accent) 85%, var(--color-primary))';
    $fillSoft = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.24)'
        : 'color-mix(in srgb, var(--color-accent) 32%, transparent)';
    $fillBlossom = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.42)'
        : 'color-mix(in srgb, var(--color-primary) 26%, var(--color-accent))';
@endphp

@if ($type === 'corners')
    <!-- Swaying Botanical Corner Ornaments (4 sudut) -->
    <div class="pointer-events-none absolute inset-0 z-10 overflow-hidden" aria-hidden="true">
        <svg class="inv-ornament-tl absolute -left-2 -top-2 h-28 w-28 sm:h-32 sm:w-32" viewBox="0 0 140 140" fill="none">
            <path d="M8 10C38 14 68 28 96 56M14 6C20 42 36 74 62 104" stroke="{{ $strokeColor }}" stroke-width="1.4" stroke-linecap="round"/>
            <path d="M36 18C48 8 64 10 68 22C56 28 42 26 36 18Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <path d="M58 34C72 24 88 28 90 42C76 46 64 42 58 34Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <path d="M18 40C8 52 12 68 24 72C30 60 28 46 18 40Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <path d="M34 66C24 78 28 94 42 96C46 84 44 72 34 66Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <circle cx="24" cy="24" r="9" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1.1"/>
            <circle cx="24" cy="24" r="3.5" fill="{{ $strokeColor }}"/>
            <circle cx="48" cy="46" r="5.5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <circle cx="82" cy="52" r="3.5" fill="{{ $fillBlossom }}"/>
            <circle cx="54" cy="86" r="3.5" fill="{{ $fillBlossom }}"/>
        </svg>

        <svg class="inv-ornament-tr absolute -right-2 -top-2 h-28 w-28 sm:h-32 sm:w-32" viewBox="0 0 140 140" fill="none">
            <g transform="translate(140 0) scale(-1 1)">
                <path d="M8 10C38 14 68 28 96 56M14 6C20 42 36 74 62 104" stroke="{{ $strokeColor }}" stroke-width="1.4" stroke-linecap="round"/>
                <path d="M36 18C48 8 64 10 68 22C56 28 42 26 36 18Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M58 34C72 24 88 28 90 42C76 46 64 42 58 34Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M18 40C8 52 12 68 24 72C30 60 28 46 18 40Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M34 66C24 78 28 94 42 96C46 84 44 72 34 66Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <circle cx="24" cy="24" r="9" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1.1"/>
                <circle cx="24" cy="24" r="3.5" fill="{{ $strokeColor }}"/>
                <circle cx="48" cy="46" r="5.5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <circle cx="82" cy="52" r="3.5" fill="{{ $fillBlossom }}"/>
                <circle cx="54" cy="86" r="3.5" fill="{{ $fillBlossom }}"/>
            </g>
        </svg>

        <svg class="inv-ornament-bl absolute -bottom-2 -left-2 h-28 w-28 sm:h-32 sm:w-32" viewBox="0 0 140 140" fill="none">
            <g transform="translate(0 140) scale(1 -1)">
                <path d="M8 10C38 14 68 28 96 56M14 6C20 42 36 74 62 104" stroke="{{ $strokeColor }}" stroke-width="1.4" stroke-linecap="round"/>
                <path d="M36 18C48 8 64 10 68 22C56 28 42 26 36 18Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M58 34C72 24 88 28 90 42C76 46 64 42 58 34Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M18 40C8 52 12 68 24 72C30 60 28 46 18 40Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <circle cx="24" cy="24" r="8.5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1.1"/>
                <circle cx="24" cy="24" r="3" fill="{{ $strokeColor }}"/>
                <circle cx="48" cy="46" r="5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            </g>
        </svg>

        <svg class="inv-ornament-br absolute -bottom-2 -right-2 h-28 w-28 sm:h-32 sm:w-32" viewBox="0 0 140 140" fill="none">
            <g transform="translate(140 140) scale(-1 -1)">
                <path d="M8 10C38 14 68 28 96 56M14 6C20 42 36 74 62 104" stroke="{{ $strokeColor }}" stroke-width="1.4" stroke-linecap="round"/>
                <path d="M36 18C48 8 64 10 68 22C56 28 42 26 36 18Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M58 34C72 24 88 28 90 42C76 46 64 42 58 34Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M18 40C8 52 12 68 24 72C30 60 28 46 18 40Z" fill="{{ $fillSoft }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <circle cx="24" cy="24" r="8.5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1.1"/>
                <circle cx="24" cy="24" r="3" fill="{{ $strokeColor }}"/>
                <circle cx="48" cy="46" r="5" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            </g>
        </svg>
    </div>

@elseif ($type === 'cover-arch')
    <!-- Decorative Chapel Arch Frame on Cover -->
    <div class="pointer-events-none absolute inset-4 sm:inset-6 z-[5] rounded-t-[170px] rounded-b-3xl border border-white/30" aria-hidden="true">
        <div class="absolute inset-2 rounded-t-[162px] rounded-b-[1.15rem] border border-white/15"></div>
        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
            <svg class="inv-float-gentle h-7 w-24" viewBox="0 0 120 32" fill="none">
                <path d="M12 20C32 20 44 10 60 6C76 10 88 20 108 20" stroke="rgba(255,255,255,0.75)" stroke-width="1.2" stroke-linecap="round"/>
                <path d="M60 3L65 11L60 19L55 11L60 3Z" fill="rgba(255,255,255,0.75)"/>
                <circle cx="42" cy="15" r="2.2" fill="rgba(255,255,255,0.65)"/>
                <circle cx="78" cy="15" r="2.2" fill="rgba(255,255,255,0.65)"/>
            </svg>
        </div>
    </div>

@elseif ($type === 'divider')
    <!-- Delicate Botanical Crest Divider -->
    <div class="my-3 flex items-center justify-center" aria-hidden="true">
        <svg class="h-5 w-36" viewBox="0 0 160 24" fill="none">
            <path d="M10 12H62M98 12H150" stroke="{{ $strokeColor }}" stroke-width="1" stroke-linecap="round" opacity="0.7"/>
            <path d="M68 12C73 6 77 6 80 12C83 6 87 6 92 12C87 18 83 18 80 12C77 18 73 18 68 12Z" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <circle cx="80" cy="12" r="2.2" fill="{{ $strokeColor }}"/>
            <circle cx="54" cy="12" r="1.6" fill="{{ $strokeColor }}" opacity="0.65"/>
            <circle cx="106" cy="12" r="1.6" fill="{{ $strokeColor }}" opacity="0.65"/>
        </svg>
    </div>

@elseif ($type === 'petals')
    <!-- Ambient Floating Petals & Soft Light Sparkles -->
    <div class="pointer-events-none absolute inset-0 z-30 overflow-hidden" aria-hidden="true">
        <span class="inv-petal" style="left: 9%; width: 10px; height: 14px; --petal-dur: 12.5s; animation-delay: -2s;"></span>
        <span class="inv-petal" style="left: 24%; width: 8px; height: 12px; --petal-dur: 14.5s; animation-delay: -6.5s;"></span>
        <span class="inv-petal" style="left: 44%; width: 11px; height: 15px; --petal-dur: 11.8s; animation-delay: -9.2s;"></span>
        <span class="inv-petal" style="left: 68%; width: 9px; height: 13px; --petal-dur: 13.4s; animation-delay: -3.7s;"></span>
        <span class="inv-petal" style="left: 86%; width: 10px; height: 14px; --petal-dur: 15.2s; animation-delay: -8.1s;"></span>

        <span class="inv-sparkle" style="left: 14%; top: 22%; width: 8px; height: 8px; --sparkle-dur: 4.2s; animation-delay: -0.8s;"></span>
        <span class="inv-sparkle" style="left: 82%; top: 18%; width: 10px; height: 10px; --sparkle-dur: 5.1s; animation-delay: -2.1s;"></span>
        <span class="inv-sparkle" style="left: 28%; top: 68%; width: 7px; height: 7px; --sparkle-dur: 3.9s; animation-delay: -1.4s;"></span>
        <span class="inv-sparkle" style="left: 76%; top: 74%; width: 9px; height: 9px; --sparkle-dur: 4.8s; animation-delay: -3.2s;"></span>
        <span class="inv-sparkle" style="left: 52%; top: 38%; width: 6px; height: 6px; --sparkle-dur: 5.5s; animation-delay: -0.4s;"></span>
    </div>
@endif
