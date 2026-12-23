<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paket extends Model
{
    protected $table = 'paket';

    protected $fillable = ['nama', 'diskon', 'is_aktif'];

    protected function casts(): array
    {
        return ['diskon' => 'decimal:2', 'is_aktif' => 'boolean'];
    }

    public function kategori()
    {
        return $this->belongsToMany(Kategori::class, 'paket_kategori');
    }

    public function invoice()
    {
        return $this->hasMany(Invoice::class);
    }
}
