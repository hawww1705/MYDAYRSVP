<?php

namespace App\Services;

use App\Models\Theme;

class ThemePaletteService
{
    /**
     * Buat palet turunan (surface, muted, text, overlay) dari 2-3 warna dasar.
     *
     * @return array<string, string>
     */
    public function deriveFromBaseColors(
        string $primaryHex,
        string $accentHex,
        string $backgroundHex,
        string $headingFont = 'Playfair Display',
        string $bodyFont = 'Plus Jakarta Sans',
    ): array {
        $primary = $this->normalizeHex($primaryHex, '#8C6239');
        $accent = $this->normalizeHex($accentHex, '#C9A27E');
        $bg = $this->normalizeHex($backgroundHex, '#FAF7F2');

        $bgLum = $this->relativeLuminance($bg);
        $isDarkBg = $bgLum < 0.35;

        if ($isDarkBg) {
            $surface = $this->mixHex($bg, '#FFFFFF', 0.08);
            $text = '#FAF7F2';
            $muted = $this->mixHex($text, $bg, 0.28);
            $overlayRgb = $this->hexToRgb($this->mixHex($bg, '#000000', 0.35));
            $overlay = sprintf('rgba(%d, %d, %d, 0.72)', $overlayRgb[0], $overlayRgb[1], $overlayRgb[2]);
        } else {
            $surface = '#FFFFFF';
            $text = $this->mixHex($primary, '#111827', 0.72);
            if ($this->contrastRatio($text, $bg) < 4.5) {
                $text = '#1F2937';
            }
            $muted = $this->mixHex($text, $bg, 0.38);
            $overlayRgb = $this->hexToRgb($this->mixHex($primary, '#111827', 0.65));
            $overlay = sprintf('rgba(%d, %d, %d, 0.65)', $overlayRgb[0], $overlayRgb[1], $overlayRgb[2]);
        }

        $fonts = Theme::availableFonts();
        $headingStack = $fonts[$headingFont]['stack'] ?? Theme::baseDesignTokens()['--font-heading'];
        $bodyStack = $fonts[$bodyFont]['stack'] ?? Theme::baseDesignTokens()['--font-body'];

        return [
            '--color-primary' => $primary,
            '--color-accent' => $accent,
            '--color-bg' => $bg,
            '--color-surface' => $surface,
            '--color-text' => $text,
            '--color-muted' => $muted,
            '--color-overlay' => $overlay,
            '--font-heading' => $headingStack,
            '--font-body' => $bodyStack,
            '--radius' => '1rem',
        ];
    }

    /**
     * Evaluasi rasio kontras WCAG AA (>= 4.5 teks normal).
     *
     * @param  array<string, string>  $tokens
     * @return array<string, array{ratio: float, passes_aa: bool, label: string}>
     */
    public function evaluateContrast(array $tokens): array
    {
        $bg = $this->normalizeHex($tokens['--color-bg'] ?? '#FAF7F2', '#FAF7F2');
        $surface = $this->normalizeHex($tokens['--color-surface'] ?? '#FFFFFF', '#FFFFFF');
        $text = $this->normalizeHex($tokens['--color-text'] ?? '#1F2937', '#1F2937');
        $primary = $this->normalizeHex($tokens['--color-primary'] ?? '#8C6239', '#8C6239');
        $overlayHex = $this->rgbaOrHexToSolidHex($tokens['--color-overlay'] ?? 'rgba(0,0,0,0.65)', $bg);

        $onBg = round($this->contrastRatio($text, $bg), 2);
        $onSurface = round($this->contrastRatio($text, $surface), 2);
        $whiteOnOverlay = round($this->contrastRatio('#FFFFFF', $overlayHex), 2);
        $whiteOnPrimary = round($this->contrastRatio('#FFFFFF', $primary), 2);

        return [
            'text_on_bg' => [
                'label' => 'Teks di atas Background',
                'ratio' => $onBg,
                'passes_aa' => $onBg >= 4.5,
            ],
            'text_on_surface' => [
                'label' => 'Teks di atas Surface (Kartu)',
                'ratio' => $onSurface,
                'passes_aa' => $onSurface >= 4.5,
            ],
            'white_on_overlay' => [
                'label' => 'Teks Putih di atas Overlay Cover',
                'ratio' => $whiteOnOverlay,
                'passes_aa' => $whiteOnOverlay >= 4.5,
            ],
            'white_on_primary' => [
                'label' => 'Teks Putih di atas Tombol Primary',
                'ratio' => $whiteOnPrimary,
                'passes_aa' => $whiteOnPrimary >= 4.5,
            ],
        ];
    }

    public function contrastRatio(string $hexA, string $hexB): float
    {
        $lumA = $this->relativeLuminance($hexA);
        $lumB = $this->relativeLuminance($hexB);
        $lighter = max($lumA, $lumB);
        $darker = min($lumA, $lumB);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    public function relativeLuminance(string $hex): float
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $channels = [$r / 255, $g / 255, $b / 255];

        $linear = array_map(function (float $c): float {
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    private function normalizeHex(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if (preg_match('/^#([0-9a-fA-F]{6})$/', $trimmed)) {
            return strtoupper($trimmed);
        }
        if (preg_match('/^#([0-9a-fA-F]{3})$/', $trimmed, $m)) {
            $h = $m[1];

            return strtoupper("#{$h[0]}{$h[0]}{$h[1]}{$h[1]}{$h[2]}{$h[2]}");
        }

        return strtoupper($fallback);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $clean = ltrim($this->normalizeHex($hex, '#000000'), '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    private function mixHex(string $hexA, string $hexB, float $weightB): string
    {
        [$r1, $g1, $b1] = $this->hexToRgb($hexA);
        [$r2, $g2, $b2] = $this->hexToRgb($hexB);
        $w = max(0.0, min(1.0, $weightB));

        $r = (int) round($r1 * (1 - $w) + $r2 * $w);
        $g = (int) round($g1 * (1 - $w) + $g2 * $w);
        $b = (int) round($b1 * (1 - $w) + $b2 * $w);

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    private function rgbaOrHexToSolidHex(string $color, string $backdropHex): string
    {
        $trimmed = trim($color);
        if (preg_match('/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([0-9.]+))?\s*\)/i', $trimmed, $m)) {
            [$br, $bg, $bb] = $this->hexToRgb($backdropHex);
            $alpha = isset($m[4]) ? max(0.0, min(1.0, (float) $m[4])) : 1.0;
            $r = (int) round((int) $m[1] * $alpha + $br * (1 - $alpha));
            $g = (int) round((int) $m[2] * $alpha + $bg * (1 - $alpha));
            $b = (int) round((int) $m[3] * $alpha + $bb * (1 - $alpha));

            return sprintf('#%02X%02X%02X', $r, $g, $b);
        }

        return $this->normalizeHex($trimmed, '#1F2937');
    }
}
