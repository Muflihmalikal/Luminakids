<?php

namespace Tests\Feature\Peserta;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeringatanBentrokJadwalTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategori_bentrok_ditolak_jika_konfirmasi_belum_dicentang(): void
    {
        [$user, $paketKode, $kategoriA, $kategoriB] = $this->siapkanData(
            mulaiA: '2026-05-10 09:00:00',
            selesaiA: '2026-05-10 11:00:00',
            mulaiB: '2026-05-10 10:00:00',
            selesaiB: '2026-05-10 12:00:00',
        );

        $response = $this->actingAs($user)
            ->withSession(['boleh_buka_paket' => true])
            ->post(route('pendaftaran.paket.store'), [
                'paket' => $paketKode,
                'kategori_ids' => [$kategoriA->id, $kategoriB->id],
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('jadwal');
        $response->assertSessionHas('bentrok_jadwal');

        $bentrok = session('bentrok_jadwal');
        $this->assertNotEmpty($bentrok);
        $this->assertSame('Matematika', $bentrok[0]['kategori_a']);
        $this->assertSame('Sains', $bentrok[0]['kategori_b']);

        $this->assertDatabaseCount('pendaftaran', 0);
        $this->assertDatabaseCount('invoice', 0);
    }

    public function test_kategori_bentrok_lolos_jika_konfirmasi_dicentang(): void
    {
        [$user, $paketKode, $kategoriA, $kategoriB] = $this->siapkanData(
            mulaiA: '2026-05-10 09:00:00',
            selesaiA: '2026-05-10 11:00:00',
            mulaiB: '2026-05-10 10:00:00',
            selesaiB: '2026-05-10 12:00:00',
        );

        $response = $this->actingAs($user)
            ->withSession(['boleh_buka_paket' => true])
            ->post(route('pendaftaran.paket.store'), [
                'paket' => $paketKode,
                'kategori_ids' => [$kategoriA->id, $kategoriB->id],
                'konfirmasi_bentrok' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('beranda'));

        $this->assertDatabaseCount('pendaftaran', 2);
        $this->assertDatabaseCount('invoice', 1);
    }

    public function test_kategori_tidak_bentrok_langsung_lolos(): void
    {
        [$user, $paketKode, $kategoriA, $kategoriB] = $this->siapkanData(
            mulaiA: '2026-05-10 08:00:00',
            selesaiA: '2026-05-10 09:30:00',
            mulaiB: '2026-05-10 10:00:00',
            selesaiB: '2026-05-10 11:30:00',
        );

        $response = $this->actingAs($user)
            ->withSession(['boleh_buka_paket' => true])
            ->post(route('pendaftaran.paket.store'), [
                'paket' => $paketKode,
                'kategori_ids' => [$kategoriA->id, $kategoriB->id],
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('beranda'));

        $this->assertDatabaseCount('pendaftaran', 2);
        $this->assertDatabaseCount('invoice', 1);
    }

    /**
     * @return array{0: User, 1: string, 2: Kategori, 3: Kategori}
     */
    private function siapkanData(
        ?string $mulaiA,
        ?string $selesaiA,
        ?string $mulaiB,
        ?string $selesaiB,
    ): array {
        $user = User::factory()->create();

        DB::table('pengguna_peran')->insert([
            'user_id' => $user->id,
            'peran' => 'peserta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pesertaId = DB::table('peserta')->insertGetId([
            'user_id' => $user->id,
            'tanggal_lahir' => '2015-05-10',
            'sekolah' => 'SD Negeri 1 Malang',
            'kelas' => 4,
            'no_wa' => '081234567890',
            'nama_wali' => 'Wali Peserta',
            'persetujuan_wali' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user->setRelation('peserta', (object) ['id' => $pesertaId]);

        $paketKode = 'juara';
        DB::table('paket')->insert([
            'nama' => 'Paket Juara (2 Kategori)',
            'diskon' => 15000,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kategoriA = Kategori::create([
            'nama' => 'Matematika',
            'kelas' => 4,
            'biaya' => 50000,
            'durasi' => 60,
            'is_aktif' => true,
            'mulai' => $mulaiA,
            'selesai' => $selesaiA,
        ]);

        $kategoriB = Kategori::create([
            'nama' => 'Sains',
            'kelas' => 4,
            'biaya' => 50000,
            'durasi' => 60,
            'is_aktif' => true,
            'mulai' => $mulaiB,
            'selesai' => $selesaiB,
        ]);

        return [$user, $paketKode, $kategoriA, $kategoriB];
    }
}
