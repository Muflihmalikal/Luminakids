<?php

namespace Tests\Unit;

use App\Models\Opsi;
use App\Models\Soal;
use App\Services\Ujian\PenilaianService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class PenilaianServiceTest extends TestCase
{
    private PenilaianService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PenilaianService();
    }

    private function buatSoal(string $tipe, float $poin, array $opsiData): Soal
    {
        $soal = new Soal([
            'tipe' => $tipe,
            'poin' => $poin,
            'isi' => 'Contoh pertanyaan',
        ]);

        $opsiModels = array_map(function (array $item) {
            $opsi = new Opsi([
                'isi' => $item['isi'],
                'benar' => $item['benar'],
            ]);
            $opsi->id = $item['id'];

            return $opsi;
        }, $opsiData);

        $soal->setRelation('opsi', new Collection($opsiModels));

        return $soal;
    }

    public function test_pg_benar_mendapat_poin_penuh(): void
    {
        $soal = $this->buatSoal('pg', 5, [
            ['id' => 1, 'isi' => 'A', 'benar' => false],
            ['id' => 2, 'isi' => 'B', 'benar' => true],
            ['id' => 3, 'isi' => 'C', 'benar' => false],
        ]);

        $this->assertSame(5.0, $this->service->hitungSkorJawaban($soal, '2'));
        $this->assertSame(5.0, $this->service->hitungSkorJawaban($soal, 2));
    }

    public function test_pg_salah_atau_kosong_bernilai_nol(): void
    {
        $soal = $this->buatSoal('pg', 5, [
            ['id' => 1, 'isi' => 'A', 'benar' => false],
            ['id' => 2, 'isi' => 'B', 'benar' => true],
        ]);

        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '1'));
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, null));
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, ''));
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '   '));
    }

    public function test_pg_kompleks_tepat_semua_mendapat_poin_penuh(): void
    {
        $soal = $this->buatSoal('pg_kompleks', 10, [
            ['id' => 10, 'isi' => 'A', 'benar' => true],
            ['id' => 11, 'isi' => 'B', 'benar' => false],
            ['id' => 12, 'isi' => 'C', 'benar' => true],
            ['id' => 13, 'isi' => 'D', 'benar' => false],
        ]);

        // JSON array berurutan & terbalik
        $this->assertSame(10.0, $this->service->hitungSkorJawaban($soal, '[10,12]'));
        $this->assertSame(10.0, $this->service->hitungSkorJawaban($soal, '["12","10"]'));
        // Format CSV
        $this->assertSame(10.0, $this->service->hitungSkorJawaban($soal, '12,10'));
    }

    public function test_pg_kompleks_kurang_atau_ada_yang_salah_bernilai_nol(): void
    {
        $soal = $this->buatSoal('pg_kompleks', 10, [
            ['id' => 10, 'isi' => 'A', 'benar' => true],
            ['id' => 11, 'isi' => 'B', 'benar' => false],
            ['id' => 12, 'isi' => 'C', 'benar' => true],
        ]);

        // Kurang satu jawaban benar
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '[10]'));
        // Semua benar dipilih, tapi ada 1 jawaban salah
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '[10,11,12]'));
        // Satu benar, satu salah
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '[10,11]'));
        // Kosong
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, '[]'));
        $this->assertSame(0.0, $this->service->hitungSkorJawaban($soal, null));
    }

    public function test_esai_mengembalikan_null(): void
    {
        $soal = $this->buatSoal('esai', 20, []);

        $this->assertNull($this->service->hitungSkorJawaban($soal, 'Jawaban uraian peserta'));
    }
}