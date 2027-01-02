<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case Menunggu = 'menunggu';
    case Lunas = 'lunas';
    case Kedaluwarsa = 'kedaluwarsa';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Bayar',
            self::Lunas => 'Lunas',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Gagal => 'Gagal',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Lunas => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Kedaluwarsa => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            self::Gagal => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        };
    }

    public function isLunas(): bool
    {
        return $this === self::Lunas;
    }

    public function isMenunggu(): bool
    {
        return $this === self::Menunggu;
    }

    public function isKedaluwarsa(): bool
    {
        return $this === self::Kedaluwarsa;
    }

    public function isGagal(): bool
    {
        return $this === self::Gagal;
    }
}