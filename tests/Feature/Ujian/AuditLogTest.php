<?php

namespace Tests\Feature\Ujian;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_kejadian_tercatat_dan_tidak_bisa_diubah(): void
    {
        $user = User::factory()->create();
        $user->peran()->create(['peran' => 'peserta']);
        $peserta = $user->peserta()->create([
            'tanggal_lahir' => '2016-01-01', 'sekolah' => 'SD Contoh', 'kelas' => 4,
            'no_wa' => '080000000000', 'nama_wali' => 'Wali Contoh', 'persetujuan_wali' => true,
        ]);
        $kategori = Kategori::create([
            'nama' => 'Sains', 'kelas' => '4-6', 'biaya' => 50000, 'durasi' => 60,
            'mulai' => now()->subHour(), 'selesai' => now()->addDay(),
        ]);
        $invoice = Invoice::create([
            'order_id' => 'TES-1', 'peserta_id' => $peserta->id,
            'subtotal' => 50000, 'total' => 50000, 'status' => 'lunas',
        ]);
        $daftar = Pendaftaran::create([
            'invoice_id' => $invoice->id, 'peserta_id' => $peserta->id,
            'kategori_id' => $kategori->id, 'token' => 'TES-TOKEN',
        ]);

        $this->actingAs($user)->post(route('ujian.mulai', $daftar), [
            'konfirmasi_siap' => '1', 'token' => 'TES-TOKEN',
        ])->assertRedirect();
        $sesi = SesiUjian::where('pendaftaran_id', $daftar->id)->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('ujian.log', [$daftar, $sesi]), ['kejadian' => 'pindah_tab', 'durasi' => 7])
            ->assertOk()->assertJson(['jumlah' => 1]);

        $this->assertDatabaseHas('audit_log', ['sesi_id' => $sesi->id, 'durasi' => 7]);
        $this->assertSame('sedang_mengerjakan', $sesi->fresh()->status);

        $this->expectException(LogicException::class);
        AuditLog::firstOrFail()->delete();
    }
}