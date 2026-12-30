<?php

namespace App\Enums;

enum Peran: string
{
    case Admin = 'admin';
    case Stakeholder = 'stakeholder';
    case Peserta = 'peserta';
    case PembuatSoal = 'pembuat_soal';
    case Korektor = 'korektor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin / Panitia',
            self::Stakeholder => 'Stakeholder',
            self::Peserta => 'Peserta / Wali',
            self::PembuatSoal => 'Pembuat Soal',
            self::Korektor => 'Korektor',
        };
    }
}