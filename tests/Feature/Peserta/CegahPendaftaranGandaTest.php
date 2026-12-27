<?php

namespace Tests\Feature\Peserta;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CegahPendaftaranGandaTest extends TestCase
{
    use RefreshDatabase;

    private function buatPeserta(User $user): int
    {
        $now = now();

        return (int) DB::table('peserta')->insertGetId([
            'user_id' => $user->id,
            'tanggal_lahir' => '2015-01-01',
            'sekolah' => 'SD Negeri Uji Coba',
            'kelas' => '4',
            'no_wa' => '081234567890',
            'nama_wali' => 'Wali Uji Coba',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function buatKategori(string $nama, string $kelas = 'SD', int|float $biaya = 50000): Kategori
    {
        $mulai = now()->addDay();

        return Kategori::create([
            'nama' => $nama,
            'kelas' => $kelas,
            'biaya' => $biaya,
            'mulai' => $mulai,
            'selesai' => $mulai->copy()->addHours(2),
            'durasi' => 120,
            'is_aktif' => true,
        ]);
    }

    private function buatInvoiceDummy(int $pesertaId, string $suffix): int
    {
        $now = now();

        return (int) DB::table('invoice')->insertGetId([
            'order_id' => 'ORD-TEST-'.$suffix,
            'peserta_id' => $pesertaId,
            'paket_id' => null,
            'subtotal' => 0,
            'diskon' => 0,
            'total' => 0,
            'status' => 'menunggu',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_peserta_dapat_mendaftar_pada_kategori_pertama_kali(): void
    {
        $user = User::factory()->create();
        $pesertaId = $this->buatPeserta($user);
        $kategori = $this->buatKategori('Matematika Dasar');

        $response = $this->actingAs($user)->post(route('pendaftaran.paket.store'), [
            'paket' => 'mandiri',
            'kategori_ids' => [$kategori->id],
        ]);

        $response->assertRedirect(route('beranda'));
        $this->assertDatabaseHas('pendaftaran', [
            'peserta_id' => $pesertaId,
            'kategori_id' => $kategori->id,
        ]);
    }

    public function test_pendaftaran_ganda_pada_kategori_yang_sama_ditolak(): void
    {
        $user = User::factory()->create();
        $pesertaId = $this->buatPeserta($user);
        $kategori = $this->buatKategori('Sains Cilik');
        $invoiceId = $this->buatInvoiceDummy($pesertaId, '1');

        DB::table('pendaftaran')->insert([
            'invoice_id' => $invoiceId,
            'peserta_id' => $pesertaId,
            'kategori_id' => $kategori->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('pendaftaran.paket'))
            ->post(route('pendaftaran.paket.store'), [
                'paket' => 'mandiri',
                'kategori_ids' => [$kategori->id],
            ]);

        $response->assertRedirect(route('pendaftaran.paket'));
        $response->assertSessionHasErrors([
            'kategori_ids.0' => 'Kamu sudah terdaftar pada salah satu kategori lomba yang dipilih.',
        ]);
        $this->assertSame(1, DB::table('pendaftaran')
            ->where('peserta_id', $pesertaId)
            ->where('kategori_id', $kategori->id)
            ->count());
    }

    public function test_database_menolak_insert_duplikat_kombinasi_peserta_dan_kategori(): void
    {
        $user = User::factory()->create();
        $pesertaId = $this->buatPeserta($user);
        $kategori = $this->buatKategori('Bahasa Inggris');
        $invoiceId = $this->buatInvoiceDummy($pesertaId, '2');

        $payload = [
            'invoice_id' => $invoiceId,
            'peserta_id' => $pesertaId,
            'kategori_id' => $kategori->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('pendaftaran')->insert($payload);

        $this->expectException(QueryException::class);
        DB::table('pendaftaran')->insert($payload);
    }
}
