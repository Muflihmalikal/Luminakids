<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_registrasi_bisa_dibuka(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
    }

    public function test_peserta_baru_bisa_mendaftar_dan_tersimpan_ke_tiga_tabel(): void
    {
        $payload = [
            'nama' => 'Budi Santoso',
            'tanggal_lahir' => '2016-05-10',
            'sekolah' => 'SDN 1 Malang',
            'kelas' => 4,
            'nama_wali' => 'Siti Aminah',
            'email' => 'budi@example.com',
            'no_wa' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan_wali' => '1',
        ];

        $response = $this->post(route('register.store'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->assertDatabaseHas('pengguna_peran', [
            'user_id' => $user->id,
            'peran' => 'peserta',
        ]);

        $this->assertDatabaseHas('peserta', [
            'user_id' => $user->id,
            'tanggal_lahir' => '2016-05-10',
            'sekolah' => 'SDN 1 Malang',
            'kelas' => 4,
            'no_wa' => '081234567890',
            'nama_wali' => 'Siti Aminah',
            'persetujuan_wali' => true,
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_validasi_gagal_jika_field_wajib_kosong_atau_persetujuan_tidak_dicentang(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), []);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'nama',
            'tanggal_lahir',
            'sekolah',
            'kelas',
            'nama_wali',
            'email',
            'no_wa',
            'password',
            'persetujuan_wali',
        ]);
    }

    public function test_email_duplikat_ditolak(): void
    {
        User::factory()->create(['email' => 'sama@example.com']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'nama' => 'Ani Wijaya',
            'tanggal_lahir' => '2015-08-20',
            'sekolah' => 'SDN 2 Malang',
            'kelas' => 5,
            'nama_wali' => 'Hendra Wijaya',
            'email' => 'sama@example.com',
            'no_wa' => '089876543210',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'persetujuan_wali' => '1',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['email']);
    }
}
