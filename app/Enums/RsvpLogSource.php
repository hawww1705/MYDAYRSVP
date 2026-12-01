<?php

namespace App\Enums;

enum RsvpLogSource: string
{
    case Web = 'web';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Web => 'Halaman Undangan',
            self::Manual => 'Manual Admin',
        };
    }
}
