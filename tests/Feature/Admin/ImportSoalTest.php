<?php

namespace Tests\Feature\Admin;

use App\Enums\Peran;
use App\Models\Kategori;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportSoalTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $user = User::factory()->create();

        $user->peran()->create([
            'peran' => Peran::Admin->value,
        ]);

        return $user;
    }

    public function test_admin_can_download_template_csv(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)->get(route('admin.soal.import.template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_import_valid_csv_creates_soal_and_opsi(): void
    {
        $user = $this->adminUser();
        $kategori = Kategori::create([
            'nama' => 'Umum',
            'kelas' => 'SD',
            'biaya' => 0,
            'mulai' => now()->addDay(),
            'selesai' => now()->addDays(2),
            'durasi' => 60,
            'is_aktif' => true,
        ]);

        $csv = implode("\n", [
            'kategori,tipe,isi,poin,opsi_a,opsi_b,opsi_c,opsi_d,kunci,rubrik',
            'Umum,pg,Ibu kota Indonesia?,10,Jakarta,Bandung,Surabaya,Medan,a,',
            'Umum,esai,Jelaskan fotosintesis,20,,,,,Sebutkan cahaya dan klorofil',
        ]);

        $file = UploadedFile::fake()->createWithContent('soal.csv', $csv);

        $response = $this->actingAs($user)
            ->post(route('admin.soal.import.store'), ['file' => $file]);

        $response->assertRedirect(route('admin.soal.index'));
        $this->assertDatabaseCount('soal', 2);
        $this->assertDatabaseHas('soal', ['kategori_id' => $kategori->id, 'tipe' => 'esai', 'poin' => 20]);
        $this->assertDatabaseHas('opsi', ['benar' => true]);
    }

    public function test_import_rejects_invalid_file_type(): void
    {
        $user = $this->adminUser();
        $file = UploadedFile::fake()->create('soal.pdf', 10, 'application/pdf');

        $response = $this->actingAs($user)
            ->post(route('admin.soal.import.store'), ['file' => $file]);

        $response->assertSessionHasErrors('file');
        $this->assertSame(0, Soal::count());
    }
}
