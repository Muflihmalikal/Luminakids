<?php

namespace Tests\Feature\Publik;

use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogKategoriTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_kategori_menampilkan_informasi_lengkap_kategori_aktif(): void
    {
        Kategori::create([
            'nama' => 'Matematika Dasar',
            'kelas' => '4–6 SD',
            'biaya' => 75000,
            'mulai' => '2026-05-10 08:00:00',
            'selesai' => '2026-05-10 09:30:00',
            'durasi' => 90,
            'jumlah_soal' => 40,
            'is_aktif' => true,
            'hasil_dipublikasikan' => false,
        ]);

        Kategori::create([
            'nama' => 'Kategori Nonaktif',
            'kelas' => '1–3 SD',
            'biaya' => 50000,
            'mulai' => '2026-05-11 08:00:00',
            'selesai' => '2026-05-11 09:00:00',
            'durasi' => 60,
            'jumlah_soal' => 25,
            'is_aktif' => false,
            'hasil_dipublikasikan' => false,
        ]);

        $response = $this->get(route('kategori.index'));

        $response->assertOk()
            ->assertSee('Matematika Dasar')
            ->assertSee('4–6 SD')
            ->assertSee('75.000')
            ->assertSee('90 menit')
            ->assertSee('40 soal')
            ->assertDontSee('Kategori Nonaktif');
    }
}
