<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jawaban extends Model
{
    protected $table = 'jawaban';

    protected $fillable = ['sesi_id', 'soal_id', 'isi', 'ragu_ragu'];

    protected function casts(): array
    {
        return [
            'ragu_ragu' => 'boolean',
            'skor' => 'decimal:2',
        ];
    }

    public function sesi()
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_id');
    }

    public function soal()
    {
        return $this->belongsTo(Soal::class);
    }
}