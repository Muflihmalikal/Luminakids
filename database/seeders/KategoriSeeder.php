<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Paket;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $ids = [];

        foreach (['Matematika Logika', 'Sains & Eksplorasi', 'Bahasa & Literasi'] as $nama) {
            $ids[] = Kategori::updateOrCreate(
                ['nama' => $nama, 'kelas' => '4-6'],
                [
                    'biaya' => 50000,
                    'mulai' => now(),
                    'selesai' => now()->addMonth(),
                    'durasi' => 60, // menit
                ]
            )->id;
        }

        $paket = Paket::updateOrCreate(['nama' => 'Paket 2 Bidang'], ['diskon' => 10000]);
        $paket->kategori()->sync([$ids[0], $ids[1]]);
    }
}
