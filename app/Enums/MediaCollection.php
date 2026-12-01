<?php

namespace App\Enums;

enum MediaCollection: string
{
    case Cover = 'cover';
    case Groom = 'groom';
    case Bride = 'bride';
    case Gallery = 'gallery';
    case Background = 'background';
    case Qris = 'qris';
    case Music = 'music';

    public function label(): string
    {
        return match ($this) {
            self::Cover => 'Foto Sampul',
            self::Groom => 'Foto Mempelai Pria',
            self::Bride => 'Foto Mempelai Wanita',
            self::Gallery => 'Galeri Foto',
            self::Background => 'Latar Belakang Section',
            self::Qris => 'Gambar QRIS Hadiah',
            self::Music => 'Musik Latar',
        };
    }

    public function mediaType(): string
    {
        return $this === self::Music ? 'audio' : 'image';
    }
}
