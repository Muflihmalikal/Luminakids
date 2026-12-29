<?php

namespace App\Services\Ujian;

use App\Enums\TipeSoal;
use App\Models\Jawaban;
use App\Models\SesiUjian;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PenilaianService
{
    public function nilaiSesi(SesiUjian $sesi): array
    {
        return DB::transaction(function () use ($sesi) {
            $kategoriId = $sesi->pendaftaran?->kategori_id;

            /** @var Collection<int, Jawaban> $jawabanPerSoal */
            $jawabanPerSoal = Jawaban::query()
                ->with(['soal.opsi'])
                ->where('sesi_id', $sesi->id)
                ->get()
                ->keyBy('soal_id');

            /** @var Collection<int, Soal> $daftarSoal */
            $daftarSoal = $kategoriId
                ? Soal::query()->with('opsi')->where('kategori_id', $kategoriId)->get()
                : $jawabanPerSoal->pluck('soal')->filter()->values();

            $totalOtomatis = 0.0;
            $totalEsai = 0.0;
            $adaEsaiBelumDinilai = false;
            $adaEsai = false;

            foreach ($daftarSoal as $soal) {
                $tipe = $this->resolveTipe($soal);
                $jawaban = $jawabanPerSoal->get($soal->id);

                if ($tipe === TipeSoal::Esai) {
                    $adaEsai = true;

                    if ($jawaban === null || $jawaban->skor === null) {
                        $adaEsaiBelumDinilai = true;
                    } else {
                        $totalEsai += (float) $jawaban->skor;
                    }

                    continue;
                }

                if ($jawaban === null) {
                    continue;
                }

                $skor = $this->hitungSkorJawaban($soal, $jawaban->isi);
                $jawaban->skor = $skor;
                $jawaban->save();

                $totalOtomatis += $skor;
            }

            $skorAkhir = round($totalOtomatis + $totalEsai, 2);
            $status = $adaEsaiBelumDinilai
                ? SesiUjian::STATUS_MENUNGGU_PENILAIAN
                : SesiUjian::STATUS_SELESAI;

            $sesi->status = $status;
            $sesi->skor_akhir = $skorAkhir;
            $sesi->save();

            return [
                'total_skor_otomatis' => round($totalOtomatis, 2),
                'skor_akhir' => $skorAkhir,
                'ada_esai' => $adaEsai,
                'status' => $status,
            ];
        });
    }

    /**
     * Menghitung skor satu jawaban berdasarkan tipe soal dan aturan bisnis:
     * - PG: poin penuh jika memilih 1 opsi yang tepat; selain itu 0.
     * - PG kompleks: poin penuh HANYA jika semua opsi benar dipilih dan tidak ada opsi salah; selain itu 0.
     * - Jawaban kosong atau salah: 0 (tanpa pengurangan nilai).
     * - Esai: mengembalikan null (menunggu koreksi manual panitia).
     */
    public function hitungSkorJawaban(Soal $soal, mixed $isiJawaban): ?float
    {
        $tipe = $this->resolveTipe($soal);

        if ($tipe === TipeSoal::Esai) {
            return null;
        }

        $kunciIds = $this->ambilKunciIds($soal);
        $pilihanIds = $this->parsePilihanIds($isiJawaban);

        if (empty($pilihanIds) || empty($kunciIds)) {
            return 0.0;
        }

        $poinPenuh = (float) $soal->poin;

        if ($tipe === TipeSoal::Pg) {
            return count($pilihanIds) === 1 && $pilihanIds === $kunciIds
                ? $poinPenuh
                : 0.0;
        }

        if ($tipe === TipeSoal::PgKompleks) {
            return $pilihanIds === $kunciIds
                ? $poinPenuh
                : 0.0;
        }

        return 0.0;
    }

    private function ambilKunciIds(Soal $soal): array
    {
        $opsi = $soal->relationLoaded('opsi')
            ? $soal->opsi
            : $soal->opsi()->get();

        $ids = $opsi
            ->where('benar', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $ids;
    }

    public function parsePilihanIds(mixed $isiJawaban): array
    {
        if ($isiJawaban === null) {
            return [];
        }

        if (is_array($isiJawaban)) {
            $raw = $isiJawaban;
        } else {
            $trimmed = trim((string) $isiJawaban);

            if ($trimmed === '') {
                return [];
            }

            $decoded = json_decode($trimmed, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $raw = is_array($decoded) ? $decoded : [$decoded];
            } elseif (str_contains($trimmed, ',')) {
                $raw = explode(',', $trimmed);
            } else {
                $raw = [$trimmed];
            }
        }

        $ids = [];
        foreach ($raw as $item) {
            if ($item === null || $item === '') {
                continue;
            }

            if (is_numeric($item)) {
                $ids[] = (int) $item;
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    private function resolveTipe(Soal $soal): ?TipeSoal
    {
        if ($soal->tipe instanceof TipeSoal) {
            return $soal->tipe;
        }

        return TipeSoal::tryFrom((string) $soal->tipe);
    }
}