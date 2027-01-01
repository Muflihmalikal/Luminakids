<?php

namespace App\Services\Pembayaran;

use App\Models\Paket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class HargaService
{
    /**
     * @param  Collection<int, object>  $kategoriList
     * @return array{subtotal: float, diskon: float, total: float, paket_id: ?int, items: array<int, array<string, mixed>>}
     */
    public function hitung(Collection $kategoriList, string $paketKode = ''): array
    {
        $items = [];
        $subtotal = 0.0;
        $kategoriIds = [];

        foreach ($kategoriList as $kategori) {
            $id = (int) $kategori->id;
            $hargaAsli = (float) ($kategori->harga ?? $kategori->biaya ?? 50000.0);
            $subtotal += $hargaAsli;
            $kategoriIds[] = $id;

            $items[] = [
                'kategori_id' => $id,
                'nama' => (string) $kategori->nama,
                'harga_asli' => round($hargaAsli, 2),
            ];
        }

        [$diskon, $paketId] = $this->hitungDiskonPaket($subtotal, $kategoriIds, $paketKode);
        $total = max(0.0, $subtotal - $diskon);

        return [
            'subtotal' => round($subtotal, 2),
            'diskon' => round($diskon, 2),
            'total' => round($total, 2),
            'paket_id' => $paketId,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, int>  $kategoriIds
     * @return array{0: float, 1: ?int}
     */
    private function hitungDiskonPaket(float $subtotal, array $kategoriIds, string $paketKode): array
    {
        if ($subtotal <= 0 || $kategoriIds === []) {
            return [0.0, null];
        }

        $paketTerbaikDiskon = 0.0;
        $paketTerbaikId = null;

        if (class_exists(Paket::class) && $this->bisaQueryPaket()) {
            $pakets = Paket::query()
                ->when(
                    Schema::hasColumn('paket', 'is_aktif'),
                    fn ($q) => $q->where('is_aktif', true)
                )
                ->with('kategori:id')
                ->get();

            foreach ($pakets as $paket) {
                $syaratIds = $paket->kategori->pluck('id')->map(fn ($id) => (int) $id)->all();
                $cocokKode = $paketKode !== '' && (($paket->kode ?? '') === $paketKode);
                $cocokKategori = $syaratIds !== [] && count(array_intersect($kategoriIds, $syaratIds)) === count($syaratIds);

                if (! $cocokKode && ! $cocokKategori) {
                    continue;
                }

                $tipeDiskon = (string) ($paket->tipe_diskon ?? 'nominal');
                $nilaiDiskon = (float) ($paket->diskon ?? $paket->potongan ?? 0);

                $potongan = $tipeDiskon === 'persen'
                    ? $subtotal * (max(0.0, min(100.0, $nilaiDiskon)) / 100)
                    : max(0.0, $nilaiDiskon);

                $potongan = min($subtotal, $potongan);

                if ($potongan > $paketTerbaikDiskon) {
                    $paketTerbaikDiskon = $potongan;
                    $paketTerbaikId = (int) $paket->id;
                }
            }
        }

        if ($paketTerbaikDiskon > 0) {
            return [$paketTerbaikDiskon, $paketTerbaikId];
        }

        $fallback = match ($paketKode) {
            'juara' => min($subtotal, 15000.0),
            default => 0.0,
        };

        return [$fallback, null];
    }

    private function bisaQueryPaket(): bool
    {
        try {
            return Schema::hasTable('paket');
        } catch (\Throwable) {
            return false;
        }
    }
}