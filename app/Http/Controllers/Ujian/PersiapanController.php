<?php

namespace App\Http\Controllers\Ujian;

use App\Enums\StatusPembayaran;
use App\Enums\TipeSoal;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersiapanController extends Controller
{
    public function show(Request $request, Pendaftaran $pendaftaran): View
    {
        $peserta = $request->user()?->peserta;

        abort_unless($peserta && (int) $pendaftaran->peserta_id === (int) $peserta->id, 403);

        $pendaftaran->loadMissing(['peserta', 'kategori', 'invoice']);

        $statusInvoice = $pendaftaran->invoice?->status;
        $sudahLunas = $statusInvoice instanceof StatusPembayaran
            ? $statusInvoice->isLunas()
            : $statusInvoice === StatusPembayaran::Lunas->value;

        abort_unless($sudahLunas, 403);

        $kategori = $pendaftaran->kategori;

        abort_if(! $kategori, 404);

        $labelLengkap = [
            TipeSoal::Pg->value => TipeSoal::Pg->label(),
            TipeSoal::PgKompleks->value => TipeSoal::PgKompleks->label(),
            TipeSoal::Esai->value => TipeSoal::Esai->label(),
        ];

        $tersedia = $kategori->soal()
            ->toBase()
            ->distinct()
            ->pluck('tipe')
            ->all();

        $daftarTipe = collect($labelLengkap)
            ->only($tersedia)
            ->values();

        $tipeSoal = match ($daftarTipe->count()) {
            0 => '-',
            1 => $daftarTipe->first(),
            2 => $daftarTipe->join(' dan '),
            default => $daftarTipe->join(', ', ', dan '),
        };

        $namaDepan = str($request->user()->name ?? 'Peserta')
            ->trim()
            ->before(' ')
            ->value();

        return view('ujian.persiapan', [
            'pendaftaran' => $pendaftaran,
            'kategori' => $kategori,
            'kelas' => $pendaftaran->peserta->kelas,
            'nama' => $namaDepan !== '' ? $namaDepan : 'Peserta',
            'jumlahSoal' => $kategori->jumlah_soal ?: $kategori->soal()->count(),
            'tipeSoal' => $tipeSoal,
        ]);
    }
}