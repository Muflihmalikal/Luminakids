<?php

namespace App\Http\Middleware;

use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Services\Ujian\SesiUjianService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekSesiUjian
{
    public function __construct(private readonly SesiUjianService $sesiService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $pendaftaran = $request->route('pendaftaran');
        $sesi = $request->route('sesi');

        if (! $pendaftaran instanceof Pendaftaran || ! $sesi instanceof SesiUjian) {
            abort(404);
        }

        $peserta = $request->user()?->peserta;

        abort_unless($peserta && (int) $pendaftaran->peserta_id === (int) $peserta->id, 403);
        abort_unless($this->sesiService->invoiceLunas($pendaftaran), 403);
        abort_unless((int) $sesi->pendaftaran_id === (int) $pendaftaran->id, 403);

        $pendaftaran->loadMissing('kategori');
        $kategori = $pendaftaran->kategori;

        abort_if(! $kategori, 404);

        $sekarang = now();

        if ($sesi->sedangBerjalan() && $this->sesiService->apakahKedaluwarsa($sesi, $sekarang)) {
            $this->sesiService->tutupOtomatis($sesi, $sekarang);
            $sesi->refresh();
        }

        if (! $sesi->sedangBerjalan()) {
            return $this->responsDitolak(
                $request,
                $pendaftaran,
                'berakhir',
                'Sesi ujian ini sudah berakhir atau tidak lagi aktif.',
                410
            );
        }

        $jadwal = $this->sesiService->cekJadwal($kategori, $sekarang);

        if (! $jadwal['tersedia']) {
            return $this->responsDitolak(
                $request,
                $pendaftaran,
                'jadwal_tidak_tersedia',
                (string) $jadwal['pesan'],
                409
            );
        }

        if (! $this->sesiService->cocokDenganBrowser($sesi, $request)) {
            return $this->responsDitolak(
                $request,
                $pendaftaran,
                'tidak_cocok',
                'Sesi ujian ini sedang aktif di perangkat atau browser lain. Hanya satu sesi aktif yang diperbolehkan.',
                409
            );
        }

        return $next($request);
    }

    private function responsDitolak(
        Request $request,
        Pendaftaran $pendaftaran,
        string $kode,
        string $pesan,
        int $httpStatus
    ): Response {
        $redirectUrl = route('ujian.persiapan', $pendaftaran);

        if ($request->expectsJson()) {
            return new JsonResponse([
                'status' => $kode,
                'pesan' => $pesan,
                'redirect' => $redirectUrl,
            ], $httpStatus);
        }

        return redirect($redirectUrl)->with('error', $pesan);
    }
}