<?php

namespace Tests\Feature\Peserta;

use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use App\Services\Pembayaran\InvoiceKedaluwarsaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceStatusTest extends TestCase
{
    use RefreshDatabase;

    private function buatInvoice(array $override = []): Invoice
    {
        $now = now();
        $suffix = Str::lower(Str::random(8));

        $userId = DB::table('users')->insertGetId([
            'name' => 'Peserta Uji',
            'email' => "peserta-{$suffix}@example.test",
            'password' => Hash::make('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $pesertaId = DB::table('peserta')->insertGetId([
            'user_id' => $userId,
            'tanggal_lahir' => '2016-01-19',
            'sekolah' => 'SD Negeri 1 Uji',
            'kelas' => '1',
            'no_wa' => '081234567890',
            'nama_wali' => 'Bapak Uji',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $paketId = DB::table('paket')->insertGetId([
            'nama' => "Paket {$suffix}",
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Invoice::query()->create(array_merge([
            'order_id' => 'INV-'.Str::upper($suffix),
            'peserta_id' => $pesertaId,
            'paket_id' => $paketId,
            'subtotal' => 50000,
            'diskon' => 0,
            'total' => 50000,
            'status' => StatusPembayaran::Menunggu,
            'kedaluwarsa_pada' => now()->addHours(24),
        ], $override));
    }

    public function test_invoice_menunggu_lewat_24_jam_menjadi_kedaluwarsa(): void
    {
        $this->travelTo(now());

        $invoice = $this->buatInvoice([
            'status' => StatusPembayaran::Menunggu,
            'kedaluwarsa_pada' => now()->addHours(24),
        ]);

        $this->travel(25)->hours();

        $service = app(InvoiceKedaluwarsaService::class);
        $updated = $service->tandaiJikaKedaluwarsa($invoice);

        $this->assertSame(StatusPembayaran::Kedaluwarsa, $updated->status);
    }

    public function test_invoice_lunas_tidak_berubah_menjadi_kedaluwarsa(): void
    {
        $invoice = $this->buatInvoice([
            'status' => StatusPembayaran::Lunas,
            'kedaluwarsa_pada' => now()->subHours(2),
        ]);

        $service = app(InvoiceKedaluwarsaService::class);
        $updated = $service->tandaiJikaKedaluwarsa($invoice);

        $this->assertSame(StatusPembayaran::Lunas, $updated->status);
    }
}