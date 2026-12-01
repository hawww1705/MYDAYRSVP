<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Pustaka Tema Undangan</h1>
    </x-slot>

    <div
        x-data="themeStudio({
            fonts: @js($fonts),
            presets: @js($themes->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'tokens' => $t->default_tokens,
                'is_preset' => $t->is_preset,
            ])->values()),
            initialTokens: @js($baseTokens)
        })"
        class="space-y-6"
    >
        <!-- Daftar Tema Tersedia (5 Preset Sistem + Tema Organisasi) -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tema Preset &amp; Pustaka Organisasi</h2>
                    <p class="text-xs text-slate-500">Pilih preset untuk diuji, duplikasikan menjadi milik EO, atau buat tema kustom baru di bawah.</p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($themes as $theme)
                    @php
                        $tk = array_merge($baseTokens, is_array($theme->default_tokens) ? $theme->default_tokens : []);
                    @endphp
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4">
                        <div>
                            <!-- Color Swatches -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex -space-x-1.5">
                                    <span class="h-6 w-6 rounded-full border border-white shadow-xs" style="background: {{ $tk['--color-bg'] }}"></span>
                                    <span class="h-6 w-6 rounded-full border border-white shadow-xs" style="background: {{ $tk['--color-primary'] }}"></span>
                                    <span class="h-6 w-6 rounded-full border border-white shadow-xs" style="background: {{ $tk['--color-accent'] }}"></span>
                                    <span class="h-6 w-6 rounded-full border border-white shadow-xs" style="background: {{ $tk['--color-text'] }}"></span>
                                </div>
                                @if ($theme->is_preset)
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Preset Sistem</span>
                                @else
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Tema EO</span>
                                @endif
                            </div>

                            <h3 class="mt-3 text-sm font-bold text-slate-900">{{ $theme->name }}</h3>
                            @if ($theme->description)
                                <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $theme->description }}</p>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                            <button
                                type="button"
                                @click="loadTokens(@js($tk))"
                                class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                Muat ke Studio
                            </button>

                            <form method="POST" action="{{ route('themes.duplicate', $theme) }}">
                                @csrf
                                <button type="submit" class="rounded-xl border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                    Duplikasi
                                </button>
                            </form>

                            @can('delete', $theme)
                                <form method="POST" action="{{ route('themes.destroy', $theme) }}" onsubmit="return confirm('Hapus tema ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-rose-200 px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Studio Pembuat Tema + Pemeriksa Kontras WCAG AA + Pratinjau Mobile -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-7">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Studio Generator Palet &amp; Tema EO</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih 3 warna dasar lalu buat palet turunan otomatis (`surface`, `muted`, `text`, `overlay`), cek kontras WCAG AA, dan simpan sebagai tema organisasi.</p>
                </div>

                <!-- Generator 3 Warna Dasar -->
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/40 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-indigo-900">Generator Palet Otomatis (3 Warna Dasar)</span>
                        <button
                            type="button"
                            @click="generateDerivedPalette()"
                            class="rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                        >
                            Buat Palet Turunan
                        </button>
                    </div>

                    <div class="mt-3 grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Primary</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" x-model="tokens['--color-primary']" class="h-9 w-11 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-primary']" class="w-full rounded-lg border-slate-200 font-mono text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Accent</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" x-model="tokens['--color-accent']" class="h-9 w-11 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-accent']" class="w-full rounded-lg border-slate-200 font-mono text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700">Background</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" x-model="tokens['--color-bg']" class="h-9 w-11 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                                <input type="text" x-model="tokens['--color-bg']" class="w-full rounded-lg border-slate-200 font-mono text-xs" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Token Turunan & Font -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Surface (Kartu)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" x-model="tokens['--color-surface']" class="h-9 w-10 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                            <input type="text" x-model="tokens['--color-surface']" class="w-full rounded-xl border-slate-200 font-mono text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Text Utama</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" x-model="tokens['--color-text']" class="h-9 w-10 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                            <input type="text" x-model="tokens['--color-text']" class="w-full rounded-xl border-slate-200 font-mono text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Muted (Subteks)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" x-model="tokens['--color-muted']" class="h-9 w-10 cursor-pointer rounded-lg border border-slate-200 p-0.5" />
                            <input type="text" x-model="tokens['--color-muted']" class="w-full rounded-xl border-slate-200 font-mono text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Overlay Cover (RGBA/Hex)</label>
                        <input type="text" x-model="tokens['--color-overlay']" class="mt-1 w-full rounded-xl border-slate-200 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Font Judul (Google Fonts)</label>
                        <select x-model="tokens['--font-heading']" class="mt-1 w-full rounded-xl border-slate-200 text-xs">
                            @foreach ($fonts as $fontName => $meta)
                                <option value="{{ $meta['stack'] }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Font Isi (Google Fonts)</label>
                        <select x-model="tokens['--font-body']" class="mt-1 w-full rounded-xl border-slate-200 text-xs">
                            @foreach ($fonts as $fontName => $meta)
                                <option value="{{ $meta['stack'] }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Pemeriksa Kontras WCAG AA -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Pemeriksa Kontras WCAG AA (&ge; 4.5:1)</h3>
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <template x-for="item in contrastChecks()" :key="item.label">
                            <div class="flex items-center justify-between rounded-xl border bg-white px-3 py-2 text-xs" :class="item.passes ? 'border-emerald-200' : 'border-amber-300 bg-amber-50/50'">
                                <span class="font-medium text-slate-700" x-text="item.label"></span>
                                <span
                                    class="rounded-full px-2 py-0.5 font-mono text-[11px] font-bold"
                                    :class="item.passes ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-200 text-amber-900'"
                                    x-text="item.ratio + ':1 ' + (item.passes ? 'AA' : 'Rendah!')"
                                ></span>
                            </div>
                        </template>
                    </div>
                    <p x-show="contrastChecks().some(i => !i.passes)" class="mt-2 text-xs font-medium text-amber-700">
                        Peringatan: Ada pasangan warna dengan rasio kontras di bawah 4.5:1. Sesuaikan warna teks, latar, atau overlay agar nyaman dibaca tamu.
                    </p>
                </div>

                <!-- Form Simpan ke Pustaka Organisasi -->
                <form method="POST" action="{{ route('themes.store') }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <template x-for="(val, key) in tokens" :key="key">
                        <input type="hidden" :name="'tokens[' + key + ']'" :value="val" />
                    </template>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-input-label for="theme-name" value="Nama Tema Baru" />
                            <input id="theme-name" type="text" name="name" required placeholder="Misal: Ivory Klasik EO" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <x-input-label for="theme-desc" value="Deskripsi (Opsional)" />
                            <input id="theme-desc" type="text" name="description" placeholder="Catatan penggunaan tema" class="mt-1 w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                            Simpan sebagai Tema Organisasi
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live Mobile Preview (360-375px) -->
            <div class="flex flex-col items-center rounded-2xl border border-slate-200/80 bg-slate-100/80 p-6 lg:col-span-5">
                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Pratinjau Langsung Mobile (360px)</p>
                <div
                    class="w-full max-w-[360px] overflow-hidden rounded-[2rem] border-[6px] border-slate-800 shadow-2xl"
                    :style="previewCssVars()"
                >
                    <div class="min-h-[540px]" style="background-color: var(--color-bg); color: var(--color-text); font-family: var(--font-body);">
                        <!-- Simulated Cover Overlay -->
                        <div class="relative px-5 py-12 text-center text-white" style="background: linear-gradient(var(--color-overlay), var(--color-overlay)), linear-gradient(135deg, var(--color-primary), var(--color-accent));">
                            <p class="text-[11px] uppercase tracking-[0.2em] opacity-90">The Wedding Of</p>
                            <h3 class="mt-2 text-3xl font-bold" style="font-family: var(--font-heading);">Raka &amp; Nadia</h3>
                            <p class="mt-2 text-xs opacity-90">Kepada Yth. Budi Santoso</p>
                            <span class="mt-4 inline-block rounded-full px-4 py-1.5 text-xs font-semibold text-white" style="background-color: var(--color-primary);">
                                Buka Undangan
                            </span>
                        </div>

                        <!-- Simulated Content Card -->
                        <div class="space-y-4 p-5">
                            <div class="rounded-2xl p-4 text-center shadow-xs" style="background-color: var(--color-surface); border: 1px solid color-mix(in srgb, var(--color-accent) 30%, transparent);">
                                <p class="text-xs italic" style="color: var(--color-muted);">
                                    "Dan di antara tanda-tanda kekuasaan-Nya..."
                                </p>
                                <h4 class="mt-2 text-lg font-bold" style="font-family: var(--font-heading); color: var(--color-primary);">
                                    Akad &amp; Resepsi
                                </h4>
                                <p class="mt-1 text-xs" style="color: var(--color-text);">Balai Kartini, Jakarta Selatan</p>
                                <button type="button" class="mt-3 w-full rounded-xl py-2 text-xs font-semibold text-white" style="background-color: var(--color-primary);">
                                    Konfirmasi Kehadiran
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function themeStudio({ initialTokens }) {
            return {
                tokens: { ...initialTokens },

                loadTokens(newTokens) {
                    this.tokens = { ...this.tokens, ...newTokens };
                },

                previewCssVars() {
                    return Object.entries(this.tokens)
                        .map(([k, v]) => `${k}: ${v}`)
                        .join('; ');
                },

                hexToRgb(hex) {
                    const clean = (hex || '#000000').replace('#', '');
                    const full = clean.length === 3
                        ? clean.split('').map(c => c + c).join('')
                        : clean.padEnd(6, '0').slice(0, 6);
                    return [
                        parseInt(full.slice(0, 2), 16) || 0,
                        parseInt(full.slice(2, 4), 16) || 0,
                        parseInt(full.slice(4, 6), 16) || 0,
                    ];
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
                    return this.rgbToHex(
                        parseInt(match[1]) * a + br * (1 - a),
                        parseInt(match[2]) * a + bg * (1 - a),
                        parseInt(match[3]) * a + bb * (1 - a),
                    );
                },

                generateDerivedPalette() {
                    const primary = this.tokens['--color-primary'] || '#8C6239';
                    const accent = this.tokens['--color-accent'] || '#C9A27E';
                    const bg = this.tokens['--color-bg'] || '#FAF7F2';
                    const bgLum = this.luminance(bg);
                    const isDark = bgLum < 0.35;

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
                    this.tokens['--color-primary'] = primary;
                    this.tokens['--color-accent'] = accent;
                },

                contrastChecks() {
                    const bg = this.tokens['--color-bg'] || '#FAF7F2';
                    const surface = this.tokens['--color-surface'] || '#FFFFFF';
                    const text = this.tokens['--color-text'] || '#1F2937';
                    const primary = this.tokens['--color-primary'] || '#8C6239';
                    const overlaySolid = this.overlayToSolidHex(this.tokens['--color-overlay'], bg);

                    const pairs = [
                        { label: 'Teks di atas Background', a: text, b: bg },
                        { label: 'Teks di atas Surface', a: text, b: surface },
                        { label: 'Putih di atas Overlay', a: '#FFFFFF', b: overlaySolid },
                        { label: 'Putih di atas Primary', a: '#FFFFFF', b: primary },
                    ];

                    return pairs.map(p => {
                        const r = Math.round(this.contrastRatio(p.a, p.b) * 100) / 100;
                        return { label: p.label, ratio: r, passes: r >= 4.5 };
                    });
                },
            };
        }
    </script>
</x-app-layout>
