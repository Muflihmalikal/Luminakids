<?php

namespace App\Http\Controllers\Ujian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ujian\SimpanJawabanRequest;
use App\Models\Jawaban;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Services\Ujian\SesiUjianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
            'daftarSoal' => $this->soalTeracak($pendaftaran, $sesi),
            'jawaban' => Jawaban::where('sesi_id', $sesi->id)->get()->keyBy('soal_id'),
            'infoWaktu' => $this->sesiService->infoWaktu($sesi),
        ]);
    }
    
    private function soalTeracak(Pendaftaran $pendaftaran, SesiUjian $sesi): Collection
    {
        $acak = fn (string $kunci) => hash_hmac('sha256', "{$sesi->id}:{$kunci}", (string) config('app.key'));

        return $pendaftaran->kategori->soal()->with('opsi:id,soal_id,isi')->get()
            ->sortBy(fn (Soal $soal) => $acak("soal-{$soal->id}"))
            ->each(fn (Soal $soal) => $soal->setRelation(
                'opsi',
                $soal->opsi->sortBy(fn ($opsi) => $acak("opsi-{$opsi->id}"))->values()
            ))
            ->values()
            ->toBase();
    }

    public function waktu(Pendaftaran $pendaftaran, SesiUjian $sesi): JsonResponse
    {
        return response()->json([
            'status' => 'aktif',
            ...$this->sesiService->infoWaktu($sesi),
        ]);
    }

    public function selesai(Pendaftaran $pendaftaran, SesiUjian $sesi): RedirectResponse
    {
        $this->sesiService->tutupOtomatis($sesi);

        return redirect()->route('ujian.persiapan', $pendaftaran);
    }

    public function simpan(SimpanJawabanRequest $request, Pendaftaran $pendaftaran, SesiUjian $sesi, Soal $soal): JsonResponse
    {
        abort_unless((int) $soal->kategori_id === (int) $pendaftaran->kategori_id, 404);

        $isi = $request->validated('jawaban');

        if (is_array($isi)) {
            $isi = $isi ? json_encode(array_map('intval', array_values($isi))) : null;
        }

        $tersimpan = DB::transaction(function () use ($request, $sesi, $soal, $isi) {
            $terkunci = SesiUjian::query()->whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->sedangBerjalan() || $this->sesiService->apakahKedaluwarsa($terkunci)) {
                return false;
            }

            Jawaban::updateOrCreate(
                ['sesi_id' => $terkunci->id, 'soal_id' => $soal->id],
                ['isi' => $isi, 'ragu_ragu' => $request->boolean('ragu_ragu')]
            );

            return true;
        });

        if (! $tersimpan) {
            return response()->json([
                'status' => 'berakhir',
                'pesan' => 'Sesi ujian ini sudah berakhir atau tidak lagi aktif.',
                'redirect' => route('ujian.persiapan', $pendaftaran),
            ], 410);
        }

        return response()->json(['tersimpan' => true]);
    }
}