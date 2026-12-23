<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peserta extends Model
{
    protected $table = 'peserta';
    protected $fillable = [
        'tanggal_lahir',
        'sekolah',
        'kelas',
        'no_wa',
        'nama_wali',
        'persetujuan_wali',
    ];
    
     protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'kelas' => 'integer',
            'persetujuan_wali' => 'boolean',
        ];
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoice()
    {
        return $this->hasMany(Invoice::class);
    }

    public function pendaftaran()
    {
        return $this->hasMany(Pendaftaran::class);
    }
}
