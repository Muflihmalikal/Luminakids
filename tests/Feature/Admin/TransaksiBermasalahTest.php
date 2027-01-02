<?php

namespace Tests\Feature\Admin;

use App\Enums\Peran;
use App\Models\Invoice;
use App\Models\PenggunaPeran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransaksiBermasalahTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_memeriksa_transaksi_bermasalah_dan_tindakan_tercatat(): void
    {
        $now = now();
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin Uji',
            'email' => 'admin-'.Str::random(6).'@example.test',
            'password' => bcrypt('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tabelPeran = (new PenggunaPeran)->getTable();
        $dataPeran = [
            'user_id' => $adminId,
            'peran' => Peran::Admin->value,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $kolomPeran = Schema::getColumnListing($tabelPeran);
        $dataPeran = array_intersect_key($dataPeran, array_flip($kolomPeran));
        DB::table($tabelPeran)->insert($dataPeran);

        $admin = User::findOrFail($adminId);

        $pesertaUserId = DB::table('users')->insertGetId([
            'name' => 'Peserta Uji',
            'email' => 'peserta-'.Str::random(6).'@example.test',
            'password' => bcrypt('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $pesertaId = DB::table('peserta')->insertGetId([
            'user_id' => $pesertaUserId,
            'tanggal_lahir' => '2016-01-19',
            'kelas' => '4 SD',
            'sekolah' => 'SD Negeri 1 Uji',
            'no_wa' => '081234567890',
            'nama_wali' => 'Bapak Uji',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $paketId = DB::table('paket')->insertGetId([
            'nama' => 'Paket Uji',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $invoiceId = DB::table('invoice')->insertGetId([
            'order_id' => 'INV-Bermasalah-01',
            'peserta_id' => $pesertaId,
            'paket_id' => $paketId,
            'subtotal' => 50000,
            'total' => 50000,
            'status' => 'gagal',
            'kedaluwarsa_pada' => $now->copy()->subHour(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $invoice = Invoice::findOrFail($invoiceId);

        $response = $this->actingAs($admin)->post(route('admin.pembayaran.tindak-lanjut', $invoice), [
            'aksi' => 'verifikasi_lunas',
            'catatan_admin' => 'Bukti transfer valid setelah dicek mutasi.',
        ]);

        $response->assertRedirect(route('admin.pembayaran.show', $invoice));
        $this->assertDatabaseHas('invoice', [
            'id' => $invoiceId,
            'status' => 'lunas',
        ]);
    }
}
