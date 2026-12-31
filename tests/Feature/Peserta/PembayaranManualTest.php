<?php

namespace Tests\Feature\Peserta;

use App\Enums\Peran;
use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use App\Models\PenggunaPeran;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembayaranManualTest extends TestCase
{
    use RefreshDatabase;

    private function buatUserPeserta(string $emailSuffix = ''): User
    {
        $user = User::factory()->create(
            $emailSuffix !== '' ? ['email' => "peserta-{$emailSuffix}@example.test"] : []
        );

        $peran = new PenggunaPeran();
        $peran->user_id = $user->id;
        $peran->peran = Peran::Peserta->value;
        $peran->save();

        return $user;
    }

    public function test_peserta_dapat_memilih_metode_qris_va_dan_ewallet_serta_menyimpan_konfirmasi_manual(): void
    {
        $user = $this->buatUserPeserta('1');

        $peserta = new Peserta();
        $peserta->user_id = $user->id;
        $peserta->tanggal_lahir = '2018-05-01';
        $peserta->sekolah = 'SDN Contoh 01';
        $peserta->kelas = '4';
        $peserta->no_wa = '081234567890';
        $peserta->nama_wali = 'Wali Peserta 01';
        $peserta->save();

        $invoice = new Invoice();
        $invoice->order_id = 'INV-TEST-001';
        $invoice->peserta_id = $peserta->id;
        $invoice->subtotal = 50000;
        $invoice->diskon = 0;
        $invoice->total = 50000;
        $invoice->status = StatusPembayaran::Menunggu;
        $invoice->save();

        $this->assertTrue(
            $user->peran()->where('peran', Peran::Peserta->value)->exists(),
            'Peran peserta belum terbaca oleh relasi User::peran().'
        );

        $response = $this->actingAs($user)
            ->get(route('peserta.pembayaran.show', $invoice));

        if ($response->status() === 403) {
            $invoice->load('peserta');
            $this->assertSame(
                $user->id,
                $invoice->peserta?->user_id,
                'Lolos CekPeran tapi gagal ownership di controller: peserta_id='
                    .($invoice->peserta_id ?? 'null')
                    .', peserta.user_id='
                    .($invoice->peserta?->user_id ?? 'null')
                    .', auth_id='
                    .$user->id
            );

            $this->fail('403 di luar peran & ownership. Detail: '.$response->getContent());
        }

        $response
            ->assertOk()
            ->assertSee('QRIS')
            ->assertSee('Virtual Account')
            ->assertSee('E-Wallet')
            ->assertSee('Rp50.000');

        $this->actingAs($user)
            ->post(route('peserta.pembayaran.store', $invoice), [
                'metode_pembayaran' => 'virtual_account',
                'kanal_pembayaran' => 'bca_va',
                'catatan_transfer' => 'Transfer an Ibu',
            ])
            ->assertRedirect(route('peserta.pembayaran.show', $invoice));

        $this->assertDatabaseHas('invoice', [
            'id' => $invoice->id,
            'metode' => 'virtual_account',
            'status' => StatusPembayaran::Menunggu->value,
        ]);
    }

    public function test_peserta_tidak_bisa_mengakses_invoice_milik_user_lain(): void
    {
        $pemilik = $this->buatUserPeserta('pemilik');
        $orangLain = $this->buatUserPeserta('lain');

        $peserta = new Peserta();
        $peserta->user_id = $pemilik->id;
        $peserta->tanggal_lahir = '2018-05-01';
        $peserta->sekolah = 'SDN Contoh 02';
        $peserta->kelas = '4';
        $peserta->no_wa = '081234567891';
        $peserta->nama_wali = 'Wali Peserta 02';
        $peserta->save();

        $invoice = new Invoice();
        $invoice->order_id = 'INV-TEST-002';
        $invoice->peserta_id = $peserta->id;
        $invoice->subtotal = 50000;
        $invoice->diskon = 0;
        $invoice->total = 50000;
        $invoice->status = StatusPembayaran::Menunggu;
        $invoice->save();

        $this->actingAs($orangLain)
            ->get(route('peserta.pembayaran.show', $invoice))
            ->assertForbidden();
    }
}