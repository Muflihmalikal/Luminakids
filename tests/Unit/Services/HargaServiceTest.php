<?php

namespace Tests\Unit\Services;

use App\Services\Pembayaran\HargaService;
use PHPUnit\Framework\TestCase;

class HargaServiceTest extends TestCase
{
    public function test_menghitung_subtotal_diskon_juara_dan_total_tidak_minus(): void
    {
        $service = new HargaService;

        $kategori = collect([
            (object) ['id' => 1, 'nama' => 'Matematika', 'harga' => 50000],
            (object) ['id' => 2, 'nama' => 'Sains', 'harga' => 50000],
        ]);

        $hasil = $service->hitung($kategori, 'juara');

        $this->assertSame(100000.0, $hasil['subtotal']);
        $this->assertSame(15000.0, $hasil['diskon']);
        $this->assertSame(85000.0, $hasil['total']);
        $this->assertGreaterThanOrEqual(0.0, $hasil['total']);
    }
}
