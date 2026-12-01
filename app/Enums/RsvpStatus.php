<?php

namespace App\Enums;

enum RsvpStatus: string
{
    case Pending = 'pending';
    case Attending = 'attending';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Attending => 'Hadir',
            self::Declined => 'Tidak Hadir',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Attending => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Declined => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }
}
