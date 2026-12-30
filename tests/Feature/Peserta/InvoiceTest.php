<?php

namespace Tests\Feature\Peserta;

use App\Enums\Peran;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_pemilik_dapat_melihat_invoice_dan_peserta_lain_mendapat_403(): void
    {
        $userPemilik = User::factory()->create();
        $userLain = User::factory()->create();

        DB::table('pengguna_peran')->insert([
            ['user_id' => $userPemilik->id, 'peran' => Peran::Peserta->value],
            ['user_id' => $userLain->id, 'peran' => Peran::Peserta->value],
        ]);

        $pesertaId = DB::table('peserta')->insertGetId([
            'user_id' => $userPemilik->id,
            'tanggal_lahir' => '2015-05-01',
            'sekolah' => 'SD Negeri 1 Malang',
            'kelas' => '4A',
            'no_wa' => '081234567890',
            'nama_wali' => 'Wali Peserta 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('peserta')->insert([
            'user_id' => $userLain->id,
            'tanggal_lahir' => '2015-05-01',
            'sekolah' => 'SD Negeri 2 Malang',
            'kelas' => '4B',
            'no_wa' => '081234567891',
            'nama_wali' => 'Wali Peserta 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $invoice = Invoice::query()->create([
            'order_id' => 'INV-TEST-001',
            'peserta_id' => $pesertaId,
            'subtotal' => 100000,
            'diskon' => 15000,
            'total' => 85000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($userPemilik)
            ->get(route('peserta.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('INV-TEST-001')
            ->assertSee('85.000');

        $this->actingAs($userLain)
            ->get(route('peserta.invoice.show', $invoice))
            ->assertForbidden();
    }
}
