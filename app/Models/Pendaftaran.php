<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    protected $table = 'pendaftaran';

    protected $fillable = ['invoice_id', 'peserta_id', 'kategori_id', 'token'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function peserta()
    {
        return $this->belongsTo(Peserta::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }
}
