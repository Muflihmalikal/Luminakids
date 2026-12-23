<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'pembuat_soal', 'korektor', 'stakeholder', 'peserta'] as $peran) {
            $user = User::firstOrCreate(
                ['email' => "$peran@contoh.test"],
                ['name' => 'Contoh ' . ucfirst(str_replace('_', ' ', $peran)), 'password' => 'password'] // otomatis di-hash
            );
            $user->peran()->firstOrCreate(['peran' => $peran]);
        }

        $peserta = User::where('email', 'peserta@contoh.test')->firstOrFail()->peserta()->firstOrCreate([], [
            'tanggal_lahir' => '2016-05-10',
            'sekolah' => 'SD Contoh',
            'kelas' => 4,
            'no_wa' => '080000000000',
            'nama_wali' => 'Wali Contoh',
            'persetujuan_wali' => true,
        ]);

        $kategori = Kategori::where('nama', 'Matematika Logika')->where('kelas', '4-6')->firstOrFail();

        $invoice = Invoice::firstOrCreate(['order_id' => 'DEMO-001'], [
            'peserta_id' => $peserta->id,
            'subtotal' => $kategori->biaya,
            'total' => $kategori->biaya,
            'status' => 'lunas',
            'waktu_bayar' => now(),
        ]);

        Pendaftaran::firstOrCreate(
            ['peserta_id' => $peserta->id, 'kategori_id' => $kategori->id],
            ['invoice_id' => $invoice->id, 'token' => 'DEMO-TOKEN']
        );
    }
}