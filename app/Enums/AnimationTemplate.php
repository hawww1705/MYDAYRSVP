<?php

namespace App\Enums;

enum AnimationTemplate: string
{
    case VintageGarden = 'vintage-garden';
    case CoquetteSketch = 'coquette-sketch';
    case FairytaleChateau = 'fairytale-chateau';
    case RetroPastelPop = 'retro-pastel-pop';

    public function label(): string
    {
        return match ($this) {
            self::VintageGarden => 'Vintage Garden',
            self::CoquetteSketch => 'Coquette Sketch',
            self::FairytaleChateau => 'Fairytale Chateau',
            self::RetroPastelPop => 'Retro Pastel Pop',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::VintageGarden => 'Botanical & Kupu-Kupu',
            self::CoquetteSketch => 'Sketsa & Pita',
            self::FairytaleChateau => 'Kastil & Merpati',
            self::RetroPastelPop => 'Pastel & Perangko',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::VintageGarden => 'Taman mawar cat air, tirai flora membuka, bingkai lengkung, kupu-kupu mengepak & kelopak 3D.',
            self::CoquetteSketch => 'Gaya editorial sketsa sepia, lampu gantung, pita coquette merah crimson & kartu countdown 2x2.',
            self::FairytaleChateau => 'Nuansa kastil taman dongeng, palet hijau sage & emas, bingkai cermin rococo & burung merpati.',
            self::RetroPastelPop => 'Pastel ceria blush & oranye, bola disko, ceri & bunga warna-warni, serta bingkai perangko.',
        };
    }

    /**
     * @return list<string>
     */
    public function swatchColors(): array
    {
        return match ($this) {
            self::VintageGarden => ['#FAF6F2', '#7E293D', '#D99AAA'],
            self::CoquetteSketch => ['#FBF7F0', '#9E1B24', '#C98B8E'],
            self::FairytaleChateau => ['#F6F7F3', '#4B6A53', '#C7AE75'],
            self::RetroPastelPop => ['#FFF8FA', '#C23160', '#F29F3D'],
        };
    }

    /**
     * @return array<string, string>
     */
    public function defaultTokens(): array
    {
        return match ($this) {
            self::VintageGarden => [
                '--color-primary' => '#7E293D',
                '--color-accent' => '#D99AAA',
                '--color-bg' => '#FAF6F2',
                '--color-surface' => '#FFFDFB',
                '--color-text' => '#2D1A20',
                '--color-muted' => '#755760',
                '--color-overlay' => 'rgba(42, 16, 24, 0.62)',
                '--font-heading' => "'Cormorant Garamond', Georgia, serif",
                '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                '--radius' => '1.15rem',
            ],
            self::CoquetteSketch => [
                '--color-primary' => '#9E1B24',
                '--color-accent' => '#C98B8E',
                '--color-bg' => '#FBF7F0',
                '--color-surface' => '#FFFDF9',
                '--color-text' => '#2B1B18',
                '--color-muted' => '#7A635B',
                '--color-overlay' => 'rgba(48, 22, 20, 0.58)',
                '--font-heading' => "'Pinyon Script', Georgia, cursive",
                '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                '--radius' => '1.1rem',
            ],
            self::FairytaleChateau => [
                '--color-primary' => '#4B6A53',
                '--color-accent' => '#C7AE75',
                '--color-bg' => '#F6F7F3',
                '--color-surface' => '#FFFFFF',
                '--color-text' => '#243127',
                '--color-muted' => '#647468',
                '--color-overlay' => 'rgba(28, 42, 32, 0.60)',
                '--font-heading' => "'Playfair Display', Georgia, serif",
                '--font-body' => "'Lora', Georgia, serif",
                '--radius' => '1.25rem',
            ],
            self::RetroPastelPop => [
                '--color-primary' => '#C23160',
                '--color-accent' => '#F29F3D',
                '--color-bg' => '#FFF8FA',
                '--color-surface' => '#FFFDF5',
                '--color-text' => '#311B28',
                '--color-muted' => '#7E5C6F',
                '--color-overlay' => 'rgba(58, 20, 40, 0.66)',
                '--font-heading' => "'Lily Script One', Georgia, cursive",
                '--font-body' => "'Poppins', system-ui, sans-serif",
                '--radius' => '1.35rem',
            ],
        };
    }

    /**
     * @return array{side: string, top: string, bottom: string}
     */
    public function assetPaths(): array
    {
        $base = "images/templates/{$this->value}";

        return [
            'side' => "{$base}/side-left.webp",
            'top' => "{$base}/top-ornament.webp",
            'bottom' => "{$base}/bottom-scene.webp",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        $assets = $this->assetPaths();

        return [
            'value' => $this->value,
            'label' => $this->label(),
            'badge' => $this->badge(),
            'description' => $this->description(),
            'swatches' => $this->swatchColors(),
            'tokens' => $this->defaultTokens(),
            'assets' => [
                'side' => asset($assets['side']),
                'top' => asset($assets['top']),
                'bottom' => asset($assets['bottom']),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function frontendList(): array
    {
        return array_map(
            static fn (self $case): array => $case->toFrontendArray(),
            self::cases(),
        );
    }
}
