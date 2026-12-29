<?php

namespace Tests\Feature\Admin;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoalTest extends TestCase
{
    use RefreshDatabase;

    private function kirim(string $peran, array $ubah = [])
    {
        $user = User::factory()->create();
        $user->peran()->create(['peran' => $peran]);
        $kategori = Kategori::create([
            'nama' => 'Matematika', 'kelas' => '4-6', 'biaya' => 50000,
            'mulai' => now(), 'selesai' => now()->addDay(), 'durasi' => 60,
        ]);

        return $this->actingAs($user)->post(route('admin.soal.store'), $ubah + [
            'kategori_id' => $kategori->id, 'tipe' => 'pg', 'isi' => 'Berapa $1+1$?',
            'poin' => 5, 'opsi' => ['1', '2'], 'kunci' => [1],
        ]);
    }

    public function test_admin_membuat_soal_dengan_kunci(): void
    {
        $this->kirim('admin')->assertRedirect(route('admin.soal.index'));

        $this->assertDatabaseHas('opsi', ['isi' => '2', 'benar' => true]);
    }

    public function test_pg_tidak_boleh_dua_kunci(): void
    {
        $this->kirim('admin', ['kunci' => [0, 1]])->assertSessionHasErrors('kunci');
    }

    public function test_esai_wajib_rubrik(): void
    {
        $this->kirim('admin', ['tipe' => 'esai'])->assertSessionHasErrors('rubrik');
    }

    public function test_peserta_ditolak(): void
    {
        $this->kirim('peserta')->assertForbidden();
    }
}