<?php

namespace App\Services\Pendaftaran;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DeteksiBentrokJadwalService
{
    /**
     * @param  Collection<int, object>  $kategoriDipilih
     * @return list<array{kategori_a: string, kategori_b: string, rentang_a: string, rentang_b: string}>
     */
    public function deteksi(Collection $kategoriDipilih): array
    {
        $items = $kategoriDipilih
            ->filter(fn ($item) => filled($item->mulai ?? null) && filled($item->selesai ?? null))
            ->values();

        $bentrok = [];
        $count = $items->count();

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $items[$i];
                $b = $items[$j];

                $aMulai = $this->toCarbon($a->mulai);
                $aSelesai = $this->toCarbon($a->selesai);
                $bMulai = $this->toCarbon($b->mulai);
                $bSelesai = $this->toCarbon($b->selesai);

                if ($aMulai->lt($bSelesai) && $bMulai->lt($aSelesai)) {
                    $bentrok[] = [
                        'kategori_a' => (string) $a->nama,
                        'kategori_b' => (string) $b->nama,
                        'rentang_a' => $aMulai->translatedFormat('d M Y H:i').' – '.$aSelesai->format('H:i').' WIB',
                        'rentang_b' => $bMulai->translatedFormat('d M Y H:i').' – '.$bSelesai->format('H:i').' WIB',
                    ];
                }
            }
        }

        return $bentrok;
    }

    private function toCarbon(mixed $value): CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : Carbon::parse($value);
    }
}
