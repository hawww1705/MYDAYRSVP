<?php

namespace App\Enums;

enum PaxRule: string
{
    case MaxAllocation = 'max_allocation';
    case Unlimited = 'unlimited';

    public function label(): string
    {
        return match ($this) {
            self::MaxAllocation => 'Maksimal Sesuai Alokasi',
            self::Unlimited => 'Tanpa Batas Alokasi',
        };
    }
}
