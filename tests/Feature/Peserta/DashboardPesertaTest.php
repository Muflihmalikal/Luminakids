<?php

namespace Tests\Feature\Peserta;

use App\Mail\InfoUjianWaliMail;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\Peserta\KirimInfoUjianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DashboardPesertaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menyembunyikan_token_dan_wa_jika_belum_lunas(): void
    {
        $user = User::factory()->create();
        $pendaftaran = new Pendaftaran([
            'invoice_id' => 1,
            'peserta_id' => 1,
            'kategori_id' => 1,
            'token' => 'LUMINA-4829',
        ]);
        $pendaftaran->setRelation('invoice', (object) ['status' => 'pending', 'paid_at' => null]);

        $this->assertFalse($pendaftaran->isLunas());
        $this->actingAs($user)
            ->get(route('peserta.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran Lunas')
            ->assertDontSee('LUMINA-4829');
    }

    public function test_service_mengirim_email_wali_hanya_jika_lunas(): void
    {
        Mail::fake();

        $pendaftaran = new Pendaftaran([
            'invoice_id' => 1,
            'peserta_id' => 1,
            'kategori_id' => 1,
            'token' => 'LUMINA-4829',
        ]);
        $pendaftaran->setRelation('invoice', (object) ['status' => 'lunas', 'paid_at' => now()]);
        $pendaftaran->setRelation('kategori', (object) ['nama' => 'Matematika Logika', 'jadwal_label' => '09:00 WIB']);

        $service = app(KirimInfoUjianService::class);
        $terkirim = $service->kirimJikaLunas(
            pendaftarans: collect([$pendaftaran]),
            emailWali: 'wali@example.com',
            namaPeserta: 'Aisyah Putri',
            kodePeserta: 'LK-04-1082',
            grupWaUrl: 'https://chat.whatsapp.com/example',
        );

        $this->assertTrue($terkirim);
        Mail::assertSent(InfoUjianWaliMail::class);
    }
}