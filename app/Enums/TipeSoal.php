<?php

namespace App\Enums;

enum TipeSoal: string
{
    case Pg = 'pg';
    case PgKompleks = 'pg_kompleks';
    case Esai = 'esai';

    public function label(): string
    {
        return match ($this) {
            self::Pg => 'Pilihan Ganda',
            self::PgKompleks => 'Pilihan Ganda Kompleks',
            self::Esai => 'Esai',
        };
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Pg => 'Pilih satu jawaban benar',
            self::PgKompleks => 'Pilih semua yang benar',
            self::Esai => 'Jawaban uraian yang dikoreksi panitia',
        };
    }
}