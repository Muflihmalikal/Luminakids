<?php

namespace Tests\Feature\Ujian;

use App\Enums\Peran;
use App\Enums\StatusPembayaran;
use App\Enums\TipeSoal;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\User;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PersiapanUjianTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $data = $this->siapkanDataDariSeeder();

        $this->get(route('ujian.persiapan', $data['pendaftaran']))
            ->assertRedirect(route('login'));
    }

    public function test_peran_selain_peserta_ditolak_403(): void
    {
        $data = $this->siapkanDataDariSeeder();

        foreach (['admin', 'pembuat_soal', 'korektor', 'stakeholder'] as $peran) {
            $user = User::where('email', "$peran@contoh.test")->firstOrFail();

            $this->actingAs($user)
                ->get(route('ujian.persiapan', $data['pendaftaran']))
                ->assertForbidden();
        }
    }

    public function test_peserta_lain_ditolak_403(): void
    {
        $data = $this->siapkanDataDariSeeder();
        $pesertaLain = $this->buatAkunPesertaTambahan('peserta2@contoh.test', 'Peserta Kedua');

        $this->actingAs($pesertaLain)
            ->get(route('ujian.persiapan', $data['pendaftaran']))
            ->assertForbidden();
    }

    public function test_user_berperan_peserta_tanpa_profil_peserta_ditolak_403(): void
    {
        $data = $this->siapkanDataDariSeeder();
        $user = User::firstOrCreate(
            ['email' => 'tanpa-profil@contoh.test'],
            ['name' => 'Tanpa Profil', 'password' => 'password'],
        );
        $user->peran()->firstOrCreate(['peran' => Peran::Peserta->value]);

        $this->actingAs($user)
            ->get(route('ujian.persiapan', $data['pendaftaran']))
            ->assertForbidden();
    }

    public function test_pendaftaran_belum_lunas_ditolak_403(): void
    {
        $data = $this->siapkanDataDariSeeder();
        $peserta = $data['user']->peserta()->firstOrFail();

        foreach ([
            StatusPembayaran::Menunggu,
            StatusPembayaran::Kedaluwarsa,
            StatusPembayaran::Gagal,
        ] as $status) {
            $kategori = $this->buatKategori('Kategori Uji ' . ucfirst($status->value), '4-6');

            $invoice = Invoice::create([
                'order_id' => 'DEMO-' . strtoupper(Str::random(6)),
                'peserta_id' => $peserta->id,
                'subtotal' => $kategori->biaya,
                'total' => $kategori->biaya,
                'status' => $status->value,
                'waktu_bayar' => null,
            ]);

            $pendaftaran = Pendaftaran::create([
                'peserta_id' => $peserta->id,
                'kategori_id' => $kategori->id,
                'invoice_id' => $invoice->id,
                'token' => 'TOKEN-' . strtoupper(Str::random(6)),
            ]);

            $this->actingAs($data['user'])
                ->get(route('ujian.persiapan', $pendaftaran))
                ->assertForbidden();
        }
    }

    public function test_peserta_lunas_melihat_durasi_jumlah_soal_tipe_soal_dan_aturan(): void
    {
        $data = $this->siapkanDataDariSeeder(buatSoal: true);

        $this->actingAs($data['user'])
            ->get(route('ujian.persiapan', $data['pendaftaran']))
            ->assertOk()
            ->assertSee('1. Informasi Ujian')
            ->assertSee('Matematika Logika')
            ->assertSee('Kelas 4 SD')
            ->assertSee('30 Soal')
            ->assertSee('60 Menit')
            ->assertSee('Pilihan Ganda, Pilihan Ganda Kompleks, dan Esai.')
            ->assertSee('2. Petunjuk Pengerjaan')
            ->assertSee('3. Tata Tertib Ujian')
            ->assertSee('4. Aturan Sistem')
            ->assertSee('5. Konfirmasi Kesiapan Peserta')
            ->assertSee('Saya sudah membaca petunjuk, menyiapkan perangkat &amp; internet, dan siap mengerjakan', false)
            ->assertSee('ujian secara jujur serta mandiri.')
            ->assertSee('6. Masukkan Token Ujian')
            ->assertSee('Token dari Dashboard')
            ->assertSee('Mulai Ujian');
    }

    public function test_tipe_soal_tampil_strip_bila_belum_ada_soal(): void
    {
        $data = $this->siapkanDataDariSeeder(buatSoal: false);

        $this->actingAs($data['user'])
            ->get(route('ujian.persiapan', $data['pendaftaran']))
            ->assertOk()
            ->assertSee('<span class="ujian-jenis-value">-</span>', false);
    }

    private function siapkanDataDariSeeder(bool $buatSoal = false): array
    {
        $kategori = $this->buatKategori('Matematika Logika', '4-6');

        $this->seed(PenggunaSeeder::class);

        $user = User::where('email', 'peserta@contoh.test')->firstOrFail();
        $pendaftaran = Pendaftaran::where('token', 'DEMO-TOKEN')->firstOrFail();

       if ($buatSoal) {
            foreach ([TipeSoal::Pg, TipeSoal::PgKompleks, TipeSoal::Esai] as $tipe) {
                DB::table('soal')->insert([
                    'kategori_id' => $kategori->id,
                    'tipe' => $tipe->value,
                    'isi' => 'Contoh soal ' . $tipe->label(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return [
            'user' => $user,
            'kategori' => $kategori,
            'pendaftaran' => $pendaftaran,
        ];
    }

    private function buatKategori(string $nama, string $kelas): Kategori
    {
        return Kategori::firstOrCreate(
            ['nama' => $nama, 'kelas' => $kelas],
            [
                'biaya' => 50000,
                'mulai' => now()->addDay(),
                'selesai' => now()->addDays(2),
                'durasi' => 60,
                'jumlah_soal' => 30,
                'link_grup' => 'https://chat.whatsapp.com/contoh',
                'is_aktif' => true,
                'hasil_dipublikasikan' => false,
            ],
        );
    }

    private function buatAkunPesertaTambahan(string $email, string $nama): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $nama, 'password' => 'password'],
        );
        $user->peran()->firstOrCreate(['peran' => Peran::Peserta->value]);
        $user->peserta()->firstOrCreate([], [
            'tanggal_lahir' => '2016-05-10',
            'sekolah' => 'SD Contoh',
            'kelas' => 4,
            'no_wa' => '080000000001',
            'nama_wali' => 'Wali Kedua',
            'persetujuan_wali' => true,
        ]);

        return $user;
    }
}