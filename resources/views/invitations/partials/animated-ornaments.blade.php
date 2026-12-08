@php
    $type = $type ?? 'garden-full';
    $tone = $tone ?? 'accent';
    $template = $template ?? 'vintage-garden';
    $assetBase = "images/templates/{$template}";
    $sideUrl = asset("{$assetBase}/side-left.webp");
    $topUrl = asset("{$assetBase}/top-ornament.webp");
    $bottomUrl = asset("{$assetBase}/bottom-scene.webp");

    $strokeColor = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.78)'
        : 'color-mix(in srgb, var(--color-accent) 88%, var(--color-primary))';
    $fillBlossom = $tone === 'light'
        ? 'rgba(255, 255, 255, 0.44)'
        : 'color-mix(in srgb, var(--color-primary) 28%, var(--color-accent))';
@endphp

@if ($type === 'garden-full')
    <!-- Full Multi-Layer Animated Stage (Side Curtains + Top Ornament + Bottom Scene) -->
    <div class="inv-stage-wrap" aria-hidden="true">
        <div class="inv-curtain-left inset-y-0 -left-4">
            <img
                src="{{ $sideUrl }}"
                alt=""
                loading="eager"
                class="inv-garland-img-l h-full w-auto max-w-none opacity-92"
            />
        </div>

        <div class="inv-curtain-right inset-y-0 -right-4">
            <div class="h-full -scale-x-100">
                <img
                    src="{{ $sideUrl }}"
                    alt=""
                    loading="eager"
                    class="inv-garland-img-r h-full w-auto max-w-none opacity-92"
                />
            </div>
        </div>

        <div class="inv-vines-top inset-x-0 -top-1">
            <img
                src="{{ $topUrl }}"
                alt=""
                loading="eager"
                class="inv-vines-img mx-auto max-h-36 w-full object-contain object-top opacity-95"
            />
        </div>

        <div class="inv-bouquet-bottom inset-x-0 -bottom-1">
            <img
                src="{{ $bottomUrl }}"
                alt=""
                loading="eager"
                class="inv-bouquet-img mx-auto max-h-40 w-full object-contain object-bottom opacity-95"
            />
        </div>
    </div>

@elseif ($type === 'garden-soft')
    <!-- Balanced Framing for Form & List Sections -->
    <div class="inv-stage-wrap" aria-hidden="true">
        <div class="inv-curtain-left inset-y-0 -left-8">
            <img
                src="{{ $sideUrl }}"
                alt=""
                loading="lazy"
                class="inv-garland-img-l h-full w-auto max-w-none opacity-65"
            />
        </div>

        <div class="inv-curtain-right inset-y-0 -right-8">
            <div class="h-full -scale-x-100">
                <img
                    src="{{ $sideUrl }}"
                    alt=""
                    loading="lazy"
                    class="inv-garland-img-r h-full w-auto max-w-none opacity-65"
                />
            </div>
        </div>

        <div class="inv-vines-top inset-x-0 -top-2">
            <img
                src="{{ $topUrl }}"
                alt=""
                loading="lazy"
                class="inv-vines-img mx-auto max-h-28 w-full object-contain object-top opacity-80"
            />
        </div>

        <div class="inv-bouquet-bottom inset-x-0 -bottom-3">
            <img
                src="{{ $bottomUrl }}"
                alt=""
                loading="lazy"
                class="inv-bouquet-img mx-auto max-h-28 w-full object-contain object-bottom opacity-75"
            />
        </div>
    </div>

@elseif ($type === 'cover-arch')
    <!-- Decorative Arch / Stationery / Retro Frame on Cover & Desktop Showcase -->
    @if ($template === 'retro-pastel-pop')
        <div class="inv-cover-arch-door pointer-events-none absolute inset-4 sm:inset-6 z-[15] rounded-[2rem] border-2 border-dashed border-white/50 shadow-[inset_0_0_36px_rgba(255,255,255,0.16)]" aria-hidden="true">
            <div class="absolute inset-2 rounded-[1.5rem] border border-white/30"></div>
        </div>
    @elseif ($template === 'coquette-sketch')
        <div class="inv-cover-arch-door pointer-events-none absolute inset-4 sm:inset-6 z-[15] rounded-2xl border border-white/45" aria-hidden="true">
            <div class="absolute inset-2 rounded-xl border border-dashed border-white/30"></div>
            <div class="absolute -top-4 left-1/2 -translate-x-1/2">
                <svg class="inv-float-gentle h-8 w-20" viewBox="0 0 80 34" fill="none">
                    <path d="M40 16C31 6 18 6 16 14C14 21 28 22 40 16Z" fill="rgba(255,255,255,0.82)"/>
                    <path d="M40 16C49 6 62 6 64 14C66 21 52 22 40 16Z" fill="rgba(255,255,255,0.82)"/>
                    <circle cx="40" cy="16" r="4.2" fill="#ffffff"/>
                    <path d="M38 19L30 31M42 19L50 31" stroke="rgba(255,255,255,0.85)" stroke-width="2.4" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    @else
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
    @endif

@elseif ($type === 'frame-topper')
    <!-- Decorative Topper / Corner Chrome on Groom & Bride Photo Frames -->
    @if ($template === 'coquette-sketch')
        <div class="pointer-events-none absolute -top-5 left-1/2 z-20 -translate-x-1/2" aria-hidden="true">
            <svg class="inv-float-gentle h-11 w-20 drop-shadow-sm" viewBox="0 0 90 48" fill="none">
                <path d="M45 20C34 7 16 6 14 17C12 27 29 28 45 20Z" fill="var(--color-primary)" stroke="#fff5f5" stroke-width="1"/>
                <path d="M45 20C56 7 74 6 76 17C78 27 61 28 45 20Z" fill="var(--color-primary)" stroke="#fff5f5" stroke-width="1"/>
                <path d="M42 23C36 32 30 40 24 45M48 23C54 32 60 40 66 45" stroke="var(--color-primary)" stroke-width="4" stroke-linecap="round"/>
                <circle cx="45" cy="20" r="5.5" fill="var(--color-primary)" stroke="#fff5f5" stroke-width="1.2"/>
            </svg>
        </div>
    @elseif ($template === 'fairytale-chateau')
        <div class="pointer-events-none absolute -top-4 left-1/2 z-20 -translate-x-1/2" aria-hidden="true">
            <svg class="inv-float-gentle h-9 w-28 drop-shadow-xs" viewBox="0 0 120 36" fill="none">
                <path d="M16 28C32 26 44 12 60 6C76 12 88 26 104 28" stroke="var(--color-accent)" stroke-width="2" stroke-linecap="round"/>
                <path d="M60 4L67 15L60 24L53 15L60 4Z" fill="var(--color-accent)"/>
                <circle cx="42" cy="19" r="3" fill="var(--color-accent)"/>
                <circle cx="78" cy="19" r="3" fill="var(--color-accent)"/>
            </svg>
        </div>
    @elseif ($template === 'retro-pastel-pop')
        <div class="pointer-events-none absolute -left-3 -top-3 z-20" aria-hidden="true">
            <svg class="inv-pop-star h-9 w-9" style="--star-dur: 3.2s;" viewBox="0 0 40 40" fill="none">
                <path d="M20 2L24 16L38 20L24 24L20 38L16 24L2 20L16 16L20 2Z" fill="var(--color-primary)"/>
            </svg>
        </div>
        <div class="pointer-events-none absolute -bottom-3 -right-3 z-20" aria-hidden="true">
            <svg class="inv-pop-star h-7 w-7" style="--star-dur: 3.8s; animation-delay: -1.4s;" viewBox="0 0 40 40" fill="none">
                <path d="M20 2L24 16L38 20L24 24L20 38L16 24L2 20L16 16L20 2Z" fill="var(--color-accent)"/>
            </svg>
        </div>
    @endif

@elseif ($type === 'butterflies')
    <!-- Template-Specific Moving Creatures & Floating Accents -->
    <div class="pointer-events-none absolute inset-0 z-30 overflow-hidden" aria-hidden="true">
        @if ($template === 'fairytale-chateau')
            <!-- 2 Gliding White Doves -->
            @foreach (['inv-dove-a', 'inv-dove-b'] as $doveCls)
                <div class="inv-dove {{ $doveCls }}">
                    <svg viewBox="0 0 56 42" fill="none" class="h-full w-full overflow-visible">
                        <g class="inv-wing-left" style="--flap-dur: 0.56s;">
                            <path d="M24 21C16 9 4 5 2 13C4 20 14 23 23 23Z" fill="#ffffff" stroke="#c7ae75" stroke-width="0.9"/>
                        </g>
                        <g class="inv-wing-right" style="--flap-dur: 0.56s;">
                            <path d="M26 20C34 7 47 4 52 11C49 19 37 22 27 22Z" fill="#faf9f4" stroke="#c7ae75" stroke-width="0.9"/>
                        </g>
                        <path d="M18 24C24 20 34 21 38 25C34 29 24 30 16 29L10 33L14 26Z" fill="#ffffff" stroke="#b5a687" stroke-width="0.8"/>
                        <circle cx="37" cy="23.5" r="3" fill="#ffffff" stroke="#b5a687" stroke-width="0.7"/>
                        <path d="M40 23.5L44 24.5L40 25.5Z" fill="#d9a84e"/>
                    </svg>
                </div>
            @endforeach
        @elseif ($template === 'retro-pastel-pop')
            <!-- Bouncing Pastel Starbursts + Playful Butterflies -->
            @foreach ([
                ['l' => '14%', 't' => '18%', 's' => 22, 'c' => '#d43f6e', 'd' => '3.1s', 'dl' => '-0.5s'],
                ['l' => '82%', 't' => '24%', 's' => 20, 'c' => '#f29f3d', 'd' => '3.7s', 'dl' => '-1.6s'],
                ['l' => '18%', 't' => '76%', 's' => 18, 'c' => '#b988e0', 'd' => '3.4s', 'dl' => '-2.2s'],
                ['l' => '80%', 't' => '70%', 's' => 24, 'c' => '#d43f6e', 'd' => '4.0s', 'dl' => '-0.9s'],
            ] as $st)
                <svg class="inv-pop-star" style="left: {{ $st['l'] }}; top: {{ $st['t'] }}; width: {{ $st['s'] }}px; height: {{ $st['s'] }}px; --star-dur: {{ $st['d'] }}; animation-delay: {{ $st['dl'] }};" viewBox="0 0 40 40" fill="none">
                    <path d="M20 2L24 16L38 20L24 24L20 38L16 24L2 20L16 16L20 2Z" fill="{{ $st['c'] }}"/>
                </svg>
            @endforeach
            @foreach ([
                ['cls' => 'inv-butterfly-a', 'flap' => '0.36s', 'c1' => '#f8bfd4', 'c2' => '#d43f6e', 'c3' => '#fff5f8'],
                ['cls' => 'inv-butterfly-b', 'flap' => '0.42s', 'c1' => '#fce094', 'c2' => '#f29f3d', 'c3' => '#fffcf0'],
            ] as $b)
                <div class="inv-butterfly {{ $b['cls'] }}" style="--flap-dur: {{ $b['flap'] }};">
                    <svg viewBox="0 0 40 36" fill="none" class="h-full w-full overflow-visible">
                        <g class="inv-wing-left">
                            <path d="M19.5 17C14 8 3 4 2.5 12.5C2 19 10 20 18.5 19Z" fill="{{ $b['c1'] }}" stroke="{{ $b['c2'] }}" stroke-width="0.9"/>
                            <path d="M19 19.5C12 20 5.5 25 8.5 30.5C11.5 35 17 29 19.5 22Z" fill="{{ $b['c2'] }}" fill-opacity="0.82"/>
                        </g>
                        <g class="inv-wing-right">
                            <path d="M20.5 17C26 8 37 4 37.5 12.5C38 19 30 20 21.5 19Z" fill="{{ $b['c1'] }}" stroke="{{ $b['c2'] }}" stroke-width="0.9"/>
                            <path d="M21 19.5C28 20 34.5 25 31.5 30.5C28.5 35 23 29 20.5 22Z" fill="{{ $b['c2'] }}" fill-opacity="0.82"/>
                        </g>
                        <ellipse cx="20" cy="19.5" rx="1.2" ry="6.2" fill="#47232c"/>
                    </svg>
                </div>
            @endforeach
        @elseif ($template === 'coquette-sketch')
            <!-- Twinkling Editorial Crimson Sparkles & Drawn Floating Hearts -->
            @foreach ([
                ['l' => '12%', 't' => '24%', 's' => 18, 'c' => '#9e1b24', 'd' => '3.4s', 'dl' => '-0.4s'],
                ['l' => '86%', 't' => '30%', 's' => 16, 'c' => '#b07b68', 'd' => '4.0s', 'dl' => '-1.8s'],
                ['l' => '16%', 't' => '72%', 's' => 15, 'c' => '#9e1b24', 'd' => '3.6s', 'dl' => '-2.5s'],
                ['l' => '84%', 't' => '68%', 's' => 19, 'c' => '#9e1b24', 'd' => '4.2s', 'dl' => '-1.1s'],
            ] as $st)
                <svg class="inv-pop-star" style="left: {{ $st['l'] }}; top: {{ $st['t'] }}; width: {{ $st['s'] }}px; height: {{ $st['s'] }}px; --star-dur: {{ $st['d'] }}; animation-delay: {{ $st['dl'] }};" viewBox="0 0 40 40" fill="none">
                    <path d="M20 2L23 17L38 20L23 23L20 38L17 23L2 20L17 17L20 2Z" fill="{{ $st['c'] }}"/>
                </svg>
            @endforeach
        @else
            <!-- 3 Animated Watercolor Flapping Butterflies (Vintage Garden) -->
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
        @endif
    </div>

@elseif ($type === 'divider')
    <!-- Template-Aware Ornamental Crest Divider -->
    <div class="my-3 flex items-center justify-center" aria-hidden="true">
        @if ($template === 'coquette-sketch')
            <svg class="h-6 w-40" viewBox="0 0 180 28" fill="none">
                <path d="M8 14H66M114 14H172" stroke="{{ $strokeColor }}" stroke-width="1" stroke-dasharray="3 3" opacity="0.75"/>
                <path d="M90 14C84 7 75 7 74 13C73 19 82 20 90 14Z" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M90 14C96 7 105 7 106 13C107 19 98 20 90 14Z" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <path d="M88 16L83 25M92 16L97 25" stroke="{{ $strokeColor }}" stroke-width="1.3" stroke-linecap="round"/>
                <circle cx="90" cy="14" r="2.4" fill="{{ $strokeColor }}"/>
            </svg>
        @else
            <svg class="h-5 w-40" viewBox="0 0 180 24" fill="none">
                <path d="M8 12H68M112 12H172" stroke="{{ $strokeColor }}" stroke-width="1.1" stroke-linecap="round" opacity="0.75"/>
                <path d="M74 12C80 5 86 5 90 12C94 5 100 5 106 12C100 19 94 19 90 12C86 19 80 19 74 12Z" fill="{{ $fillBlossom }}" stroke="{{ $strokeColor }}" stroke-width="1"/>
                <circle cx="90" cy="12" r="2.5" fill="{{ $strokeColor }}"/>
                <circle cx="60" cy="12" r="1.8" fill="{{ $strokeColor }}" opacity="0.7"/>
                <circle cx="120" cy="12" r="1.8" fill="{{ $strokeColor }}" opacity="0.7"/>
            </svg>
        @endif
    </div>

@elseif ($type === 'petals')
    <!-- Rich Multi-Depth Falling 3D Petals & Rising Bokeh (Tinted per Template) -->
    @php
        $petalPalette = match ($template) {
            'coquette-sketch' => [['#f8d8dc', '#b8323e'], ['#fae8e0', '#cfa098'], ['#f6cbd2', '#9e1b24']],
            'fairytale-chateau' => [['#ffffff', '#e6e0d0'], ['#eef4ec', '#b7cab9'], ['#fbf7ea', '#d6c192']],
            'retro-pastel-pop' => [['#f8c4d8', '#d43f6e'], ['#fce4a6', '#f29f3d'], ['#dfd0f5', '#a67bd4']],
            default => [['#f8d2dd', '#d17892'], ['#faece4', '#deb7a8'], ['#eec0cd', '#9f3e59']],
        };
    @endphp
    <div class="pointer-events-none absolute inset-0 z-30 overflow-hidden" aria-hidden="true">
        @foreach ([
            ['l' => '5%',  'w' => 11, 'h' => 15, 'd' => '11.4s', 'dl' => '-1.2s', 'pi' => 0, 'soft' => false, 'a' => '0.84'],
            ['l' => '14%', 'w' => 15, 'h' => 20, 'd' => '14.2s', 'dl' => '-6.8s', 'pi' => 1, 'soft' => true,  'a' => '0.68'],
            ['l' => '23%', 'w' => 9,  'h' => 13, 'd' => '10.6s', 'dl' => '-3.4s', 'pi' => 2, 'soft' => false, 'a' => '0.82'],
            ['l' => '33%', 'w' => 13, 'h' => 17, 'd' => '13.1s', 'dl' => '-9.5s', 'pi' => 1, 'soft' => false, 'a' => '0.78'],
            ['l' => '45%', 'w' => 10, 'h' => 14, 'd' => '12.0s', 'dl' => '-4.9s', 'pi' => 0, 'soft' => false, 'a' => '0.85'],
            ['l' => '57%', 'w' => 16, 'h' => 21, 'd' => '15.4s', 'dl' => '-11.2s','pi' => 2, 'soft' => true,  'a' => '0.64'],
            ['l' => '68%', 'w' => 11, 'h' => 15, 'd' => '11.8s', 'dl' => '-2.7s', 'pi' => 0, 'soft' => false, 'a' => '0.84'],
            ['l' => '79%', 'w' => 9,  'h' => 13, 'd' => '10.9s', 'dl' => '-7.6s', 'pi' => 1, 'soft' => false, 'a' => '0.80'],
            ['l' => '88%', 'w' => 14, 'h' => 18, 'd' => '13.8s', 'dl' => '-5.1s', 'pi' => 2, 'soft' => true,  'a' => '0.72'],
            ['l' => '94%', 'w' => 10, 'h' => 14, 'd' => '12.6s', 'dl' => '-8.4s', 'pi' => 0, 'soft' => false, 'a' => '0.82'],
        ] as $p)
            @php [$c1, $c2] = $petalPalette[$p['pi']]; @endphp
            <span
                class="inv-petal {{ $p['soft'] ? 'inv-petal-soft' : '' }}"
                style="left: {{ $p['l'] }}; width: {{ $p['w'] }}px; height: {{ $p['h'] }}px; --petal-dur: {{ $p['d'] }}; --petal-c1: {{ $c1 }}; --petal-c2: {{ $c2 }}; --petal-alpha: {{ $p['a'] }}; animation-delay: {{ $p['dl'] }};"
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
