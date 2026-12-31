<?php

namespace App\Http\Controllers\Ujian;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function simpan(Request $request, Pendaftaran $pendaftaran, SesiUjian $sesi): JsonResponse
    {
        $data = $request->validate([
            'kejadian' => ['required', 'in:pindah_tab,pindah_jendela'],
            'durasi' => ['required', 'integer', 'min:1', 'max:86400'],
        ]);

        $agen = (string) $request->userAgent();

        AuditLog::create([
            'sesi_id' => $sesi->id,
            'kejadian' => $data['kejadian'],
            'waktu' => now()->subSeconds($data['durasi']),
            'durasi' => $data['durasi'],
            'ip' => $request->ip(),
            'perangkat' => $this->cocokkan($agen, [
                'iPad' => 'iPad', 'iPhone' => 'iPhone', 'Android' => 'Android',
                'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux',
            ]),
            'browser' => $this->cocokkan($agen, [
                'Edg' => 'Edge', 'OPR/' => 'Opera', 'Firefox' => 'Firefox',
                'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari',
            ]),
        ]);

        return response()->json(['jumlah' => AuditLog::where('sesi_id', $sesi->id)->count()]);
    }

    private function cocokkan(string $agen, array $peta): string
    {
        foreach ($peta as $cari => $nama) {
            if (str_contains($agen, $cari)) {
                return $nama;
            }
        }

        return 'Lainnya';
    }
}