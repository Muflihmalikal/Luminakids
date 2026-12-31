<?php

namespace App\Services\Pembayaran;

use Illuminate\Support\Collection;

class HargaService
{
    /**
     * @param  Collection<int, object>  $kategoriList
     * @return array{subtotal: float, diskon: float, total: float, items: array<int, array<string, mixed>>}
     */
    public function hitung(Collection $kategoriList, string $paketKode): array
    {
        $items = [];
        $subtotal = 0.0;

        foreach ($kategoriList as $kategori) {
            $hargaAsli = (float) ($kategori->harga ?? $kategori->biaya ?? 50000);
            $subtotal += $hargaAsli;

            $items[] = [
                'kategori_id' => (int) $kategori->id,
                'nama' => (string) $kategori->nama,
                'harga_asli' => $hargaAsli,
            ];
        }

        $diskon = match ($paketKode) {
            'juara' => max(0.0, min($subtotal, 15000.0)),
            default => 0.0,
        };

        $total = max(0.0, $subtotal - $diskon);

        return [
            'subtotal' => round($subtotal, 2),
            'diskon' => round($diskon, 2),
            'total' => round($total, 2),
            'items' => $items,
        ];
    }
}
