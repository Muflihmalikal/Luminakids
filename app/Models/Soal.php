<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = ['kategori_id', 'tipe', 'isi', 'poin', 'rubrik', 'gambar'];

    protected function casts(): array
    {
        return ['poin' => 'decimal:2'];
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function opsi()
    {
        return $this->hasMany(Opsi::class);
    }
}
