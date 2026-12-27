<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesiUjian extends Model
{
    public const STATUS_SEDANG_MENGERJAKAN = 'sedang_mengerjakan';
    public const STATUS_MENUNGGU_PENILAIAN = 'menunggu_penilaian';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'sesi_ujian';

    protected $fillable = [
        'pendaftaran_id',
        'mulai',
        'batas_selesai',
        'selesai',
        'status',
        'sesi_aktif_peserta_id',
        'token_sesi_hash',
        'skor_akhir',
    ];

    protected $casts = [
        'mulai' => 'datetime',
        'batas_selesai' => 'datetime',
        'selesai' => 'datetime',
        'skor_akhir' => 'decimal:2',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function sedangBerjalan(): bool
    {
        return $this->status === self::STATUS_SEDANG_MENGERJAKAN;
    }

    public static function sessionKey(int $sesiId): string
    {
        return "ujian_sesi_token.{$sesiId}";
    }
}