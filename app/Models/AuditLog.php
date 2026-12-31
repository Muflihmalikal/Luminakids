<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = ['sesi_id', 'kejadian', 'waktu', 'durasi', 'ip', 'perangkat', 'browser'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Audit log tidak boleh dihapus.'));
    }

    protected function casts(): array
    {
        return ['waktu' => 'datetime', 'durasi' => 'integer'];
    }

    public function sesi()
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_id');
    }
}