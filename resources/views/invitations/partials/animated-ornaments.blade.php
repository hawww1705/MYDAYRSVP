@php
    $type = $type ?? 'garden-full';
    $tone = $tone ?? 'accent';
    $strokeColor = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.78)'
        : 'color-mix(in srgb, var(--color-accent) 88%, var(--color-primary))';
    $fillBlossom = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.44)'
        : 'color-mix(in srgb, var(--color-primary) 28%, var(--color-accent))';
@endphp

@if ($type === 'garden-full')
    <!-- Lush Katsudoto-Style Full Botanical Garden Stage (Left/Right Curtains + Top Vines + Bottom Bouquet) -->
    <div class="inv-stage-wrap" aria-hidden="true">
        <div class="inv-curtain-left inset-y-0 -left-4">
            <img
                src="{{ asset('images/animated/side-garland.webp') }}"
                alt=""
                loading="eager"
                class="inv-garland-img-l h-full w-auto max-w-none opacity-92"
            />
        </div>

        <div class="inv-curtain-right inset-y-0 -right-4">
            <div class="h-full -scale-x-100">
                <img
                    src="{{ asset('images/animated/side-garland.webp') }}"
                    alt=""
                    loading="eager"
                    class="inv-garland-img-r h-full w-auto max-w-none opacity-92"
                />
            </div>
        </div>

        <div class="inv-vines-top inset-x-0 -top-1">
            <img
                src="{{ asset('images/animated/top-vines.webp') }}"
                alt=""
                loading="eager"
                class="inv-vines-img mx-auto max-h-36 w-full object-contain object-top opacity-95"
            />
        </div>

        <div class="inv-bouquet-bottom inset-x-0 -bottom-1">
            <img
                src="{{ asset('images/animated/bottom-bouquet.webp') }}"
                alt=""
                loading="eager"
                class="inv-bouquet-img mx-auto max-h-40 w-full object-contain object-bottom opacity-95"
            />
        </div>
    </div>

@elseif ($type === 'garden-soft')
    <!-- Balanced Botanical Framing for Form/List Sections (Top Vines + Subtle Side Garlands + Bottom Corner Florals) -->
    <div class="inv-stage-wrap" aria-hidden="true">
        <div class="inv-curtain-left inset-y-0 -left-8">
            <img
                src="{{ asset('images/animated/side-garland.webp') }}"
                alt=""
                loading="lazy"
                class="inv-garland-img-l h-full w-auto max-w-none opacity-65"
            />
        </div>

        <div class="inv-curtain-right inset-y-0 -right-8">
            <div class="h-full -scale-x-100">
                <img
                    src="{{ asset('images/animated/side-garland.webp') }}"
                    alt=""
                    loading="lazy"
                    class="inv-garland-img-r h-full w-auto max-w-none opacity-65"
                />
            </div>
        </div>

        <div class="inv-vines-top inset-x-0 -top-2">
            <img
                src="{{ asset('images/animated/top-vines.webp') }}"
                alt=""
                loading="lazy"
                class="inv-vines-img mx-auto max-h-28 w-full object-contain object-top opacity-80"
            />
        </div>

        <div class="inv-bouquet-bottom inset-x-0 -bottom-3">
            <img
                src="{{ asset('images/animated/bottom-bouquet.webp') }}"
                alt=""
                loading="lazy"
                class="inv-bouquet-img mx-auto max-h-28 w-full object-contain object-bottom opacity-75"
            />
        </div>
    </div>

@elseif ($type === 'cover-arch')
    <!-- Katsudoto Chapel Arch Doorway Frame on Cover & Desktop Left Panel -->
    <div class="inv-cover-arch-door pointer-events-none absolute inset-4 sm:inset-6 z-[15] rounded-t-[175px] rounded-b-3xl border-2 border-white/35 shadow-[inset_0_0_40px_rgba(255,255,255,0.12)]" aria-hidden="true">
        <div class="absolute inset-2 rounded-t-[166px] rounded-b-[1.15rem] border border-dashed border-white/25"></div>
        <div class="absolute -top-4 left-1/2 -translate-x-1/2">
            <svg class="inv-float-gentle h-8 w-28" viewBox="0 0 120 34" fill="none">
                <path d="M10 22C32 22 44 10 60 6C76 10 88 22 110 22" stroke="rgba(255,255,255,0.85)" stroke-width="1.3" stroke-linecap="round"/>
                <path d="M60 3L66 12L60 21L54 12L60 3Z" fill="rgba(255,255,255,0.88)"/>
                <circle cx="40" cy="16" r="2.5" fill="rgba(255,255,255,0.78)"/>
                <circle cx="80" cy="16" r="2.5" fill="rgba(255,255,255,0.78)"/>
                <circle cx="24" cy="20" r="1.6" fill="rgba(255,255,255,0.62)"/>
                <circle cx="96" cy="20" r="1.6" fill="rgba(255,255,255,0.62)"/>
            </svg>
        </div>
    </div>

@elseif ($type === 'butterflies')
    <!-- 3 Animated Watercolor Flapping Butterflies Gliding Across the Stage -->
    <div class="pointer-events-none absolute inset-0 z-30 overflow-hidden" aria-hidden="true">
        @foreach ([
            ['cls' => 'inv-butterfly-a', 'flap' => '0.40s', 'c1' => '#f8ced9', 'c2' => '#b74d68', 'c3' => '#fff4f7'],
            ['cls' => 'inv-butterfly-b', 'flap' => '0.46s', 'c1' => '#f6e1c3', 'c2' => '#b98744', 'c3' => '#fff9ee'],
            ['cls' => 'inv-butterfly-c', 'flap' => '0.38s', 'c1' => '#f2bfd0', 'c2' => '#8d2f4b', 'c3' => '#fff0f4'],
        ] as $b)
            <div class="inv-butterfly {{ $b['cls'] }}" style="--flap-dur: {{ $b['flap'] }};">
                <svg viewBox="0 0 40 36" fill="none" class="h-full w-full overflow-visible">
                    <g class="inv-wing-left">
                        <path d="M19.5 17C14 8 3 4 2.5 12.5C2 19 10 20 18.5 19Z" fill="{{ $b['c1'] }}" stroke="{{ $b['c2'] }}" stroke-width="0.9"/>
                        <path d="M19 19.5C12 20 5.5 25 8.5 30.5C11.5 35 17 29 19.5 22Z" fill="{{ $b['c2'] }}" fill-opacity="0.82" stroke="{{ $b['c2'] }}" stroke-width="0.7"/>
                        <circle cx="10.5" cy="12.5" r="2.2" fill="{{ $b['c3'] }}" fill-opacity="0.8"/>
                    </g>
                    <g class="inv-wing-right">
                        <path d="M20.5 17C26 8 37 4 37.5 12.5C38 19 30 20 21.5 19Z" fill="{{ $b['c1'] }}" stroke="{{ $b['c2'] }}" stroke-width="0.9"/>
                        <path d="M21 19.5C28 20 34.5 25 31.5 30.5C28.5 35 23 29 20.5 22Z" fill="{{ $b['c2'] }}" fill-opacity="0.82" stroke="{{ $b['c2'] }}" stroke-width="0.7"/>
                        <circle cx="29.5" cy="12.5" r="2.2" fill="{{ $b['c3'] }}" fill-opacity="0.8"/>
                    </g>
                    <ellipse cx="20" cy="19.5" rx="1.2" ry="6.2" fill="#47232c"/>
                    <path d="M19.5 13.5C18 10 16.2 8.8 15 8.5M20.5 13.5C22 10 23.8 8.8 25 8.5" stroke="#47232c" stroke-width="0.75" stroke-linecap="round"/>
                </svg>
            </div>
        @endforeach
    </div>

@elseif ($type === 'divider')
    <!-- Ornate Botanical Crest Divider -->
    <div class="my-3 flex items-center justify-center" aria-hidden="true">
        <svg class="h-5 w-40" viewBox="0 0 180 24" fill="none">
            <path d="M8 12H68M112 12H172" stroke="{{ $strokeColor }}" stroke-width="1.1" stroke-linecap="round" opacity="0.75"/>
            <path d="M74 12C80 5 86 5 90 12C94 5 100 5 106 12C100 19 94 19 90 12C86 19 80 19 74 12Z" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
            <circle cx="90" cy="12" r="2.5" fill="{{ $strokeColor }}"/>
            <circle cx="60" cy="12" r="1.8" fill="{{ $strokeColor }}" opacity="0.7"/>
            <circle cx="120" cy="12" r="1.8" fill="{{ $strokeColor }}" opacity="0.7"/>
        </svg>
    </div>

@elseif ($type === 'petals')
    <!-- Rich Multi-Depth Falling 3D Rose Petals + Rising Firefly Bokeh -->
    <div class="pointer-events-none absolute inset-0 z-30 overflow-hidden" aria-hidden="true">
        @foreach ([
            ['l' => '5%',  'w' => 11, 'h' => 15, 'd' => '11.4s', 'dl' => '-1.2s', 'c1' => '#f8d2dd', 'c2' => '#d17892', 'soft' => false, 'a' => '0.84'],
            ['l' => '14%', 'w' => 15, 'h' => 20, 'd' => '14.2s', 'dl' => '-6.8s', 'c1' => '#fbe4ea', 'c2' => '#dca1b1', 'soft' => true,  'a' => '0.68'],
            ['l' => '23%', 'w' => 9,  'h' => 13, 'd' => '10.6s', 'dl' => '-3.4s', 'c1' => '#eec0cd', 'c2' => '#9f3e59', 'soft' => false, 'a' => '0.82'],
            ['l' => '33%', 'w' => 13, 'h' => 17, 'd' => '13.1s', 'dl' => '-9.5s', 'c1' => '#faece4', 'c2' => '#deb7a8', 'soft' => false, 'a' => '0.78'],
            ['l' => '45%', 'w' => 10, 'h' => 14, 'd' => '12.0s', 'dl' => '-4.9s', 'c1' => '#f7ccd8', 'c2' => '#c46480', 'soft' => false, 'a' => '0.85'],
            ['l' => '57%', 'w' => 16, 'h' => 21, 'd' => '15.4s', 'dl' => '-11.2s','c1' => '#f9dbe4', 'c2' => '#c77a90', 'soft' => true,  'a' => '0.64'],
            ['l' => '68%', 'w' => 11, 'h' => 15, 'd' => '11.8s', 'dl' => '-2.7s', 'c1' => '#f3c3d1', 'c2' => '#9a3954', 'soft' => false, 'a' => '0.84'],
            ['l' => '79%', 'w' => 9,  'h' => 13, 'd' => '10.9s', 'dl' => '-7.6s', 'c1' => '#fcf1ec', 'c2' => '#d9b0a0', 'soft' => false, 'a' => '0.80'],
            ['l' => '88%', 'w' => 14, 'h' => 18, 'd' => '13.8s', 'dl' => '-5.1s', 'c1' => '#f8d2dd', 'c2' => '#c86a84', 'soft' => true,  'a' => '0.72'],
            ['l' => '94%', 'w' => 10, 'h' => 14, 'd' => '12.6s', 'dl' => '-8.4s', 'c1' => '#f5cad6', 'c2' => '#b04e68', 'soft' => false, 'a' => '0.82'],
        ] as $p)
            <span
                class="inv-petal {{ $p['soft'] ? 'inv-petal-soft' : '' }}"
                style="left: {{ $p['l'] }}; width: {{ $p['w'] }}px; height: {{ $p['h'] }}px; --petal-dur: {{ $p['d'] }}; --petal-c1: {{ $p['c1'] }}; --petal-c2: {{ $p['c2'] }}; --petal-alpha: {{ $p['a'] }}; animation-delay: {{ $p['dl'] }};"
            ></span>
        @endforeach

        @foreach ([
            ['l' => '12%', 't' => '24%', 's' => 9,  'd' => '4.6s', 'dl' => '-0.7s', 'dr' => '16px'],
            ['l' => '26%', 't' => '72%', 's' => 11, 'd' => '5.4s', 'dl' => '-2.3s', 'dr' => '-14px'],
            ['l' => '41%', 't' => '36%', 's' => 7,  'd' => '4.1s', 'dl' => '-1.5s', 'dr' => '12px'],
            ['l' => '58%', 't' => '82%', 's' => 10, 'd' => '5.8s', 'dl' => '-3.6s', 'dr' => '-18px'],
            ['l' => '73%', 't' => '28%', 's' => 8,  'd' => '4.9s', 'dl' => '-0.4s', 'dr' => '15px'],
            ['l' => '86%', 't' => '64%', 's' => 12, 'd' => '6.1s', 'dl' => '-2.9s', 'dr' => '-12px'],
            ['l' => '19%', 't' => '48%', 's' => 8,  'd' => '5.2s', 'dl' => '-4.1s', 'dr' => '14px'],
            ['l' => '81%', 't' => '42%', 's' => 7,  'd' => '4.4s', 'dl' => '-1.8s', 'dr' => '-16px'],
        ] as $sp)
            <span
                class="inv-sparkle"
                style="left: {{ $sp['l'] }}; top: {{ $sp['t'] }}; width: {{ $sp['s'] }}px; height: {{ $sp['s'] }}px; --sparkle-dur: {{ $sp['d'] }}; --bokeh-drift: {{ $sp['dr'] }}; animation-delay: {{ $sp['dl'] }};"
            ></span>
        @endforeach
    </div>
@endif
