<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoice';

    protected $fillable = [
        'order_id', 'peserta_id', 'paket_id', 'subtotal', 'diskon', 'total',
        'status', 'metode', 'waktu_bayar', 'kedaluwarsa_pada',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total' => 'decimal:2',
            'status' => StatusPembayaran::class,
            'waktu_bayar' => 'datetime',
            'kedaluwarsa_pada' => 'datetime',
        ];
    }

    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }

    public function pendaftaran()
    {
        return $this->hasMany(Pendaftaran::class);
    }
}