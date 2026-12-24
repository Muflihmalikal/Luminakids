<?php

namespace App\Http\Controllers\Ujian;

use App\Enums\TipeSoal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ujian\MulaiUjianRequest;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Services\Ujian\SesiUjianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersiapanController extends Controller
{
    public function __construct(private readonly SesiUjianService $sesiService)
    {
    }

    public function show(Request $request, Pendaftaran $pendaftaran): View
    {
        $peserta = $request->user()?->peserta;

        abort_unless($peserta && (int) $pendaftaran->peserta_id === (int) $peserta->id, 403);

        $pendaftaran->loadMissing(['peserta', 'kategori', 'invoice']);

        abort_unless($this->sesiService->invoiceLunas($pendaftaran), 403);

        $kategori = $pendaftaran->kategori;

        abort_if(! $kategori, 404);

        $statusPersiapan = $this->sesiService->statusPersiapan($request, $peserta, $pendaftaran, $kategori);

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
            'bisaMulai' => $statusPersiapan['bisaMulai'],
            'bisaLanjutkan' => $statusPersiapan['bisaLanjutkan'],
            'sesiIni' => $statusPersiapan['sesiIni'],
            'peringatan' => $statusPersiapan['peringatan'],
        ]);
    }

    public function mulai(MulaiUjianRequest $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $peserta = $request->user()->peserta;
        $hasil = $this->sesiService->mulaiAtauLanjutkan(
            $request,
            $peserta,
            $pendaftaran,
            (string) $request->validated('token')
        );

        if ($hasil['status'] === 'token_salah') {
            return back()->withInput()->withErrors(['token' => $hasil['pesan']]);
        }

        if ($hasil['status'] === 'gagal') {
            return back()->withInput()->with('error', $hasil['pesan']);
        }

        if ($hasil['status'] === 'baru') {
            $request->session()->put(
                SesiUjian::sessionKey($hasil['sesi']->id),
                $hasil['token_sesi']
            );
        }

        return redirect()->route('ujian.kerjakan', [
            'pendaftaran' => $pendaftaran,
            'sesi' => $hasil['sesi'],
        ]);
    }
}