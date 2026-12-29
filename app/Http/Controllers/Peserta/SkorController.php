<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Services\Pdf\SkorPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SkorController extends Controller
{
    public function unduh(Request $request, Pendaftaran $pendaftaran, SkorPdfService $layanan): Response
    {
        abort_unless((int) $pendaftaran->peserta_id === (int) $request->user()->peserta?->id, 403);

        $sesi = $layanan->sesiSiap($pendaftaran);
        abort_unless($sesi, 403, 'Hasil belum tersedia.');

        return Pdf::loadView('pdf.skor', $layanan->data($pendaftaran, $sesi))
            ->setPaper('a4')
            ->download('skor-'.str($pendaftaran->kategori->nama)->slug().'.pdf');
    }
}