<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipeSoal;
use App\Http\Controllers\Controller;
use App\Models\Jawaban;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Services\Ujian\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KoreksiController extends Controller
{
    public function __construct(private readonly PenilaianService $penilaianService)
    {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', SesiUjian::STATUS_MENUNGGU_PENILAIAN);

        $query = SesiUjian::query()
            ->select(['id', 'pendaftaran_id', 'selesai', 'status', 'skor_akhir'])
            ->with([
                'pendaftaran:id,kategori_id',
                'pendaftaran.kategori:id,nama,kelas',
            ])
            ->whereIn('status', [
                SesiUjian::STATUS_MENUNGGU_PENILAIAN,
                SesiUjian::STATUS_SELESAI,
            ])
            ->whereHas('pendaftaran.kategori.soal', fn ($q) => $q->where('tipe', TipeSoal::Esai->value))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SesiUjian::STATUS_MENUNGGU_PENILAIAN])
            ->orderByDesc('selesai');

        if (in_array($statusFilter, [SesiUjian::STATUS_MENUNGGU_PENILAIAN, SesiUjian::STATUS_SELESAI], true)) {
            $query->where('status', $statusFilter);
        }

        $daftarSesi = $query->get()->map(function (SesiUjian $sesi) {
            $kategoriId = $sesi->pendaftaran?->kategori_id;

            $totalEsai = $kategoriId
                ? Soal::where('kategori_id', $kategoriId)
                    ->where('tipe', TipeSoal::Esai->value)
                    ->count()
                : 0;

            $sudahDinilai = Jawaban::query()
                ->where('sesi_id', $sesi->id)
                ->whereNotNull('skor')
                ->whereHas('soal', fn ($q) => $q->where('tipe', TipeSoal::Esai->value))
                ->count();

            $sesi->total_esai = $totalEsai;
            $sesi->esai_dinilai = $sudahDinilai;

            return $sesi;
        });

        $jumlahMenunggu = SesiUjian::where('status', SesiUjian::STATUS_MENUNGGU_PENILAIAN)->count();

        return view('admin.koreksi.index', [
            'daftarSesi' => $daftarSesi,
            'statusFilter' => $statusFilter,
            'jumlahMenunggu' => $jumlahMenunggu,
        ]);
    }

    public function show(SesiUjian $sesi): View
    {
        abort_if($sesi->sedangBerjalan(), 404);

        $sesi->load([
            'pendaftaran:id,kategori_id',
            'pendaftaran.kategori:id,nama,kelas',
        ]);

        $kategoriId = $sesi->pendaftaran?->kategori_id;

        $daftarEsai = Soal::query()
            ->where('kategori_id', $kategoriId)
            ->where('tipe', TipeSoal::Esai->value)
            ->orderBy('id')
            ->get();

        $jawabanEsai = Jawaban::query()
            ->where('sesi_id', $sesi->id)
            ->whereIn('soal_id', $daftarEsai->pluck('id'))
            ->get()
            ->keyBy('soal_id');

        return view('admin.koreksi.show', [
            'sesi' => $sesi,
            'daftarEsai' => $daftarEsai,
            'jawabanEsai' => $jawabanEsai,
        ]);
    }

    public function simpan(Request $request, SesiUjian $sesi, Soal $soal): RedirectResponse
    {
        abort_if($sesi->sedangBerjalan(), 404);

        $sesi->loadMissing('pendaftaran:id,kategori_id');
        abort_unless((int) $soal->kategori_id === (int) $sesi->pendaftaran?->kategori_id, 404);

        $tipe = $soal->tipe instanceof TipeSoal ? $soal->tipe : TipeSoal::tryFrom((string) $soal->tipe);
        abort_unless($tipe === TipeSoal::Esai, 404);

        $poinMaks = (float) $soal->poin;

        $validated = $request->validate([
            'skor' => ['required', 'numeric', 'min:0', 'max:' . $poinMaks],
        ], [
            'skor.required' => 'Nilai esai wajib diisi.',
            'skor.numeric' => 'Nilai esai harus berupa angka.',
            'skor.min' => 'Nilai esai tidak boleh kurang dari 0.',
            'skor.max' => "Nilai esai maksimal {$poinMaks} poin.",
        ]);

        $jawaban = Jawaban::firstOrCreate(
            ['sesi_id' => $sesi->id, 'soal_id' => $soal->id],
            ['isi' => null, 'ragu_ragu' => false]
        );

        $jawaban->skor = round((float) $validated['skor'], 2);
        $jawaban->save();

        $hasil = $this->penilaianService->nilaiSesi($sesi);

        $pesan = $hasil['status'] === SesiUjian::STATUS_SELESAI
            ? 'Nilai tersimpan. Semua esai sudah dinilai dan status ujian sekarang Selesai.'
            : 'Nilai tersimpan. Status ujian masih Menunggu Penilaian sampai semua esai dinilai.';

        return redirect()
            ->route('admin.koreksi.show', $sesi)
            ->with('sukses', $pesan);
    }
}