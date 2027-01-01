<?php

namespace Tests\Feature\Admin;

use App\Enums\Peran;
use App\Models\Kategori;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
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

    public function test_admin_can_download_template_xlsx(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)->get(route('admin.soal.import.template'));

        $response->assertOk();
        $response->assertDownload('contoh-soal.xlsx');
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

    public function test_import_valid_xlsx_supports_pg_kompleks_and_opsi_e(): void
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

        $tmpPath = storage_path('framework/testing/test-import-soal.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0777, true);
        }

        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Soal');

        $rows = [
            ['tipe', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'poin', 'rubrik'],
            ['pg', 'Hasil 2 + 3?', '4', '5', '6', '7', '8', 'b', '10', ''],
            ['pg_kompleks', 'Pilih bilangan genap', '1', '2', '3', '4', '6', 'b,d,e', '15', ''],
            ['esai', 'Jelaskan pecahan senilai', '', '', '', '', '', '', '20', 'Sebutkan contoh ekuivalen'],
        ];

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        try {
            $file = new UploadedFile(
                $tmpPath,
                'contoh-soal.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->actingAs($user)
                ->post(route('admin.soal.import.store'), [
                    'kategori_id' => $kategori->id,
                    'file' => $file,
                ]);

            $response->assertRedirect(route('admin.soal.index'));
            $this->assertDatabaseCount('soal', 3);

            $soalPgk = Soal::where('tipe', 'pg_kompleks')->firstOrFail();
            $this->assertDatabaseHas('opsi', ['soal_id' => $soalPgk->id, 'isi' => '6', 'benar' => true]);
            $this->assertSame(3, $soalPgk->opsi()->where('benar', true)->count());
        } finally {
            @unlink($tmpPath);
        }
    }
}