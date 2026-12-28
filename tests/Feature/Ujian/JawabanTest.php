<?php

namespace Tests\Feature\Ujian;

use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JawabanTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(): array
    {
        $user = User::factory()->create();
        $user->peran()->create(['peran' => 'peserta']);
        $peserta = $user->peserta()->create([
            'tanggal_lahir' => '2016-01-01', 'sekolah' => 'SD Contoh', 'kelas' => 4,
            'no_wa' => '080000000000', 'nama_wali' => 'Wali Contoh', 'persetujuan_wali' => true,
        ]);
        $kategori = Kategori::create([
            'nama' => 'Matematika', 'kelas' => '4-6', 'biaya' => 50000,
            'mulai' => now()->subHour(), 'selesai' => now()->addDay(), 'durasi' => 60,
        ]);
        $invoice = Invoice::create([
            'order_id' => 'TES-1', 'peserta_id' => $peserta->id,
            'subtotal' => 50000, 'total' => 50000, 'status' => 'lunas',
        ]);
        $daftar = Pendaftaran::create([
            'invoice_id' => $invoice->id, 'peserta_id' => $peserta->id, 'kategori_id' => $kategori->id,
            'token' => 'TES-TOKEN',
        ]);
        $soal = $kategori->soal()->create(['tipe' => 'pg', 'isi' => '1 + 1 = ?']);
        $opsi = $soal->opsi()->create(['isi' => '2', 'benar' => true]);
        // Mulai lewat alur asli supaya token sesi browser ikut tersimpan
        $this->actingAs($user)->post(route('ujian.mulai', $daftar), [
            'konfirmasi_siap' => '1', 'token' => 'TES-TOKEN',
        ])->assertRedirect();

        $sesi = SesiUjian::where('pendaftaran_id', $daftar->id)->firstOrFail();
        $url = route('ujian.jawaban', [$daftar, $sesi, $soal]);

        return [$user, $daftar, $sesi, $soal, $opsi, $url];
    }

    public function test_jawaban_dan_ragu_ragu_tersimpan(): void
    {
        [$user, , $sesi, $soal, $opsi, $url] = $this->siapkan();

        $this->actingAs($user)->putJson($url, ['jawaban' => [$opsi->id], 'ragu_ragu' => true])->assertOk();

        $this->assertDatabaseHas('jawaban', [
            'sesi_id' => $sesi->id, 'soal_id' => $soal->id, 'isi' => "[$opsi->id]", 'ragu_ragu' => true,
        ]);
    }

    public function test_opsi_yang_bukan_milik_soal_ditolak(): void
    {
        [$user, , , , $opsi, $url] = $this->siapkan();

        $this->actingAs($user)->putJson($url, ['jawaban' => [$opsi->id + 99], 'ragu_ragu' => false])
            ->assertUnprocessable();
    }

    public function test_tidak_bisa_menyimpan_setelah_waktu_habis(): void
    {
        [$user, , , , $opsi, $url] = $this->siapkan();
        $this->travel(61)->minutes();

        $this->actingAs($user)->putJson($url, ['jawaban' => [$opsi->id], 'ragu_ragu' => false])->assertStatus(410);
    }

    public function test_halaman_tidak_memuat_kunci_jawaban(): void
    {
        [$user, $daftar, $sesi] = $this->siapkan();

        $this->actingAs($user)->get(route('ujian.kerjakan', [$daftar, $sesi]))
            ->assertOk()
            ->assertViewHas('daftarSoal', fn ($d) => ! array_key_exists('benar', $d->first()->opsi->first()->getAttributes()));
    }

    public function test_peserta_mengumpulkan_lalu_tidak_bisa_mengubah(): void
    {
        [$user, $daftar, $sesi, , $opsi, $url] = $this->siapkan();

        $this->actingAs($user)->post(route('ujian.selesai', [$daftar, $sesi]))
            ->assertRedirect(route('ujian.persiapan', $daftar));

        $this->assertSame(SesiUjian::STATUS_SELESAI, $sesi->fresh()->status);
        $this->actingAs($user)->putJson($url, ['jawaban' => [$opsi->id], 'ragu_ragu' => false])->assertStatus(410);
    }

    public function test_terkumpul_otomatis_saat_waktu_habis(): void
    {
        [, , $sesi] = $this->siapkan();
        $this->travel(61)->minutes();

        $this->artisan('ujian:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame(SesiUjian::STATUS_SELESAI, $sesi->fresh()->status);
        $this->assertNotNull($sesi->fresh()->selesai);
    }
}