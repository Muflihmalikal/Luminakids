<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Opsi extends Model
{
    protected $table = 'opsi';

    protected $fillable = [
        'isi',
        'benar',
    ];

    protected function casts(): array
    {
        return [
            'benar' => 'boolean',
        ];
    }

    public function soal()
    {
        return $this->belongsTo(Soal::class);
    }
}
