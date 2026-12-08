<?php

namespace App\Enums;

enum InvitationMode: string
{
    case Standard = 'standard';
    case Animated = 'animated';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Undangan Standard',
            self::Animated => 'Undangan Animasi',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Standard => 'Tampilan bersih 1 halaman penuh per layar tanpa ornamen atau efek gerak tambahan.',
            self::Animated => 'Animasi masuk bertahap per halaman, ornamen & bingkai bergerak sesuai template pilihan, efek partikel melayang, dan tombol musik vinyl berputar.',
        };
    }
}
