<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class SoalSeeder extends Seeder
{
    public function run(): void
    {
        $bank = [
            'Matematika Logika' => [
                ['pg', 'Hasil dari 125 + 278 adalah ...', ['393' => false, '403' => true, '413' => false, '303' => false]],
                ['pg', 'Keliling persegi dengan sisi 8 cm adalah ...', ['16 cm' => false, '24 cm' => false, '32 cm' => true, '64 cm' => false]],
                ['pg_kompleks', 'Pilih semua bilangan yang merupakan kelipatan 3.', ['9' => true, '12' => true, '20' => false, '25' => false]],
                ['esai', 'Ibu membeli 3 kotak berisi 12 kue, lalu membagikan 10 kue. Berapa sisanya? Jelaskan caramu.', 'Jawaban 26. Cara: 3 x 12 = 36, lalu 36 - 10 = 26.'],
            ],
            'Sains & Eksplorasi' => [
                ['pg', 'Proses tumbuhan membuat makanannya sendiri disebut ...', ['Fotosintesis' => true, 'Penguapan' => false, 'Pencernaan' => false, 'Pernapasan' => false]],
                ['pg', 'Pada tekanan normal di permukaan laut, air mendidih pada suhu ...', ['50 °C' => false, '75 °C' => false, '100 °C' => true, '150 °C' => false]],
                ['pg_kompleks', 'Pilih semua hewan yang termasuk mamalia.', ['Paus' => true, 'Kelelawar' => true, 'Ayam' => false, 'Katak' => false]],
                ['esai', 'Mengapa kita perlu menghemat air? Berikan dua contoh cara menghematnya.', 'Menyebut alasan yang masuk akal dan dua contoh cara menghemat air.'],
            ],
            'Bahasa & Literasi' => [
                ['pg', 'Persamaan kata "pandai" adalah ...', ['Malas' => false, 'Pintar' => true, 'Lambat' => false, 'Takut' => false]],
                ['pg', 'Lawan kata "tinggi" adalah ...', ['Besar' => false, 'Panjang' => false, 'Rendah' => true, 'Lebar' => false]],
                ['pg_kompleks', 'Pilih semua kata baku.', ['Apotek' => true, 'Nasihat' => true, 'Apotik' => false, 'Nasehat' => false]],
                ['esai', 'Tulislah tiga kalimat runtut tentang kegiatanmu di pagi hari.', 'Tiga kalimat, urut waktunya, huruf kapital dan tanda baca tepat.'],
            ],
        ];

        foreach ($bank as $nama => $daftar) {
            $kategori = Kategori::where('nama', $nama)->where('kelas', '4-6')->firstOrFail();

            foreach ($daftar as [$tipe, $isi, $data]) {
                $soal = $kategori->soal()->firstOrCreate(
                    ['isi' => $isi],
                    [
                        'tipe' => $tipe,
                        'poin' => $tipe === 'esai' ? 10 : 5,
                        'rubrik' => $tipe === 'esai' ? $data : null,
                    ]
                );

                if ($tipe !== 'esai' && $soal->wasRecentlyCreated) {
                    foreach ($data as $teks => $benar) {
                        // key angka otomatis jadi integer di PHP
                        $soal->opsi()->create(['isi' => (string) $teks, 'benar' => $benar]);
                    }
                }
            }

            $kategori->update(['jumlah_soal' => $kategori->soal()->count()]);
        }
    }
}
