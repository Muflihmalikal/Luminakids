<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = [
        'nama', 'kelas', 'biaya', 'harga', 'mulai', 'selesai', 'durasi',
        'jumlah_soal', 'link_grup', 'is_aktif', 'hasil_dipublikasikan',
    ];

    protected function casts(): array
    {
        return [
            'biaya' => 'decimal:2',
            'harga' => 'decimal:2',
            'mulai' => 'datetime',
            'selesai' => 'datetime',
            'is_aktif' => 'boolean',
            'hasil_dipublikasikan' => 'boolean',
        ];
    }

    public function paket()
    {
        return $this->belongsToMany(Paket::class, 'paket_kategori');
    }

    public function soal()
    {
        return $this->hasMany(Soal::class);
    }

    public function pendaftaran()
    {
        return $this->hasMany(Pendaftaran::class);
    }
}