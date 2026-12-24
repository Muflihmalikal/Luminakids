<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenggunaPeran extends Model
{
    protected $table = 'pengguna_peran';

    protected $fillable = ['peran'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
