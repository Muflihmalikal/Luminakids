<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Services\Pdf\SkorPdfService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SkorPdfService $skor): View
    {
        $user = $request->user();

        $pendaftarans = Pendaftaran::query()
            ->with(['invoice', 'peserta', 'kategori'])
            ->whereHas('peserta', fn ($query) => $query->where('user_id', $user->id))
            ->latest('id')
            ->get();

        $isLunas = $pendaftarans->contains(fn (Pendaftaran $pendaftaran) => $pendaftaran->isLunas());
        $grupWaUrl = $isLunas ? config('services.lumina.grup_wa_url') : null;
        $pendaftaranUtama = $pendaftarans->first();

        return view('peserta.dashboard', [
            'user' => $user,
            'pendaftarans' => $pendaftarans,
            'pendaftaranUtama' => $pendaftaranUtama,
            'isLunas' => $isLunas,
            'grupWaUrl' => $grupWaUrl,
            'bisaUnduh' => $pendaftarans->filter(fn (Pendaftaran $p) => $skor->sesiSiap($p))->pluck('id'),
        ]);
    }
}