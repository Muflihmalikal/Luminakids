<?php

namespace App\Http\Controllers\Ujian;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Services\Ujian\SesiUjianService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function __construct(private readonly SesiUjianService $sesiService)
    {
    }

    public function show(Pendaftaran $pendaftaran, SesiUjian $sesi): View
    {
        $pendaftaran->loadMissing('kategori');

        return view('ujian.soal', [
            'pendaftaran' => $pendaftaran,
            'kategori' => $pendaftaran->kategori,
            'sesi' => $sesi,
            'infoWaktu' => $this->sesiService->infoWaktu($sesi),
        ]);
    }

    public function waktu(Pendaftaran $pendaftaran, SesiUjian $sesi): JsonResponse
    {
        return response()->json([
            'status' => 'aktif',
            ...$this->sesiService->infoWaktu($sesi),
        ]);
    }
}