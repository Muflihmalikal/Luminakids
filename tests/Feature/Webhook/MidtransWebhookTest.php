<?php

namespace Tests\Feature\Webhook;

use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_invalid_signature(): void
    {
        config()->set('services.midtrans.server_key', 'Mid-server-test-key');

        $response = $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'INV-001',
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ]);

        $response->assertStatus(403);
    }

    public function test_webhook_updates_invoice_to_lunas_and_is_idempotent(): void
    {
        $serverKey = 'Mid-server-test-key';
        config()->set('services.midtrans.server_key', $serverKey);

        $invoice = $this->createInvoice('INV-002', StatusPembayaran::Menunggu);

        $signature = hash('sha512', 'INV-002200100000.00'.$serverKey);

        $payload = [
            'order_id' => 'INV-002',
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ];

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJson(['state' => 'updated']);

        $invoice->refresh();
        $this->assertSame(StatusPembayaran::Lunas, $invoice->status);
        $this->assertNotNull($invoice->waktu_bayar);

        $paidAt = $invoice->waktu_bayar;

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJson(['state' => 'ignored_duplicate']);

        $invoice->refresh();
        $this->assertSame(StatusPembayaran::Lunas, $invoice->status);
        $this->assertEquals($paidAt, $invoice->waktu_bayar);
    }

    public function test_webhook_does_not_downgrade_lunas_invoice(): void
    {
        $serverKey = 'Mid-server-test-key';
        config()->set('services.midtrans.server_key', $serverKey);

        $invoice = $this->createInvoice('INV-003', StatusPembayaran::Lunas, now()->subHour());

        $signature = hash('sha512', 'INV-003200100000.00'.$serverKey);

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'INV-003',
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'expire',
            'signature_key' => $signature,
        ])
            ->assertOk()
            ->assertJson(['state' => 'ignored_terminal']);

        $this->assertSame(StatusPembayaran::Lunas, $invoice->fresh()->status);
    }

    private function createInvoice(
        string $orderId,
        StatusPembayaran $status,
        ?Carbon $waktuBayar = null,
    ): Invoice {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Peserta Uji',
            'email' => "peserta-{$orderId}@example.test",
            'password' => bcrypt('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pesertaId = DB::table('peserta')->insertGetId([
            'user_id' => $userId,
            'tanggal_lahir' => '2015-05-19',
            'sekolah' => 'SDN Uji 01',
            'kelas' => '5',
            'no_wa' => '081234567890',
            'nama_wali' => 'Budi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kategoriId = DB::table('kategori')->insertGetId([
            'nama' => 'Kategori Uji',
            'kelas' => '5',
            'biaya' => 100000,
            'mulai' => now()->addDay(),
            'selesai' => now()->addDays(2),
            'durasi' => 60,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $paketId = DB::table('paket')->insertGetId([
            'nama' => 'Paket Uji',
            'diskon' => 0.00,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Invoice::create([
            'order_id' => $orderId,
            'peserta_id' => $pesertaId,
            'paket_id' => $paketId,
            'subtotal' => 100000.00,
            'diskon' => 0.00,
            'total' => 100000.00,
            'status' => $status,
            'metode' => 'qris',
            'waktu_bayar' => $waktuBayar,
        ]);
    }
}
