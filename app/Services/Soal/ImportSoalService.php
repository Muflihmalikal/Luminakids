<?php

namespace App\Services\Soal;

use App\Models\Kategori;
use App\Models\Soal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportSoalService
{
    /**
     * @return array{errors: array<int, array{baris: int, pesan: string}>, summary: array{berhasil: int, gagal: int}}
     */
    public function import(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return [
                'errors' => [['baris' => 0, 'pesan' => 'File tidak dapat dibaca.']],
                'summary' => ['berhasil' => 0, 'gagal' => 1],
            ];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [
                'errors' => [['baris' => 0, 'pesan' => 'File kosong.']],
                'summary' => ['berhasil' => 0, 'gagal' => 1],
            ];
        }

        $cleanHeader = ltrim($firstLine, "\xEF\xBB\xBF");
        $delimiter = substr_count($cleanHeader, ';') > substr_count($cleanHeader, ',') ? ';' : ',';
        $headers = array_map(
            fn ($col) => Str::of((string) $col)->trim()->lower()->toString(),
            str_getcsv($cleanHeader, $delimiter)
        );

        $kategoriMap = Kategori::pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [Str::lower(trim((string) $nama)) => $id]);

        $errors = [];
        $rowsToInsert = [];
        $lineNumber = 1;

        while (($raw = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;
            if ($raw === [null] || count(array_filter($raw, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $row[$key] = isset($raw[$idx]) ? trim((string) $raw[$idx]) : '';
                }
            }

            $validated = $this->validateRow($row, $lineNumber, $kategoriMap);
            if ($validated['error'] !== null) {
                $errors[] = ['baris' => $lineNumber, 'pesan' => $validated['error']];
                continue;
            }

            $rowsToInsert[] = $validated['data'];
        }

        fclose($handle);

        if ($errors !== []) {
            return [
                'errors' => $errors,
                'summary' => ['berhasil' => 0, 'gagal' => count($errors)],
            ];
        }

        DB::transaction(function () use ($rowsToInsert): void {
            foreach ($rowsToInsert as $item) {
                $soal = Soal::create([
                    'kategori_id' => $item['kategori_id'],
                    'tipe' => $item['tipe'],
                    'isi' => $item['isi'],
                    'poin' => $item['poin'],
                    'rubrik' => $item['rubrik'],
                ]);

                foreach ($item['opsi'] as $opsi) {
                    $soal->opsi()->create($opsi);
                }
            }
        });

        return [
            'errors' => [],
            'summary' => [
                'berhasil' => count($rowsToInsert),
                'gagal' => 0,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  \Illuminate\Support\Collection<string, int>  $kategoriMap
     * @return array{error: ?string, data?: array<string, mixed>}
     */
    private function validateRow(array $row, int $lineNumber, $kategoriMap): array
    {
        $kategoriKey = Str::lower($row['kategori'] ?? '');
        $kategoriId = $kategoriMap->get($kategoriKey);
        if (! $kategoriId) {
            return ['error' => "Kategori '{$row['kategori']}' tidak ditemukan."];
        }

        $tipe = Str::lower($row['tipe'] ?? '');
        $isi = $row['isi'] ?? '';
        $poin = filter_var($row['poin'] ?? null, FILTER_VALIDATE_INT);

        if ($isi === '') {
            return ['error' => 'Kolom isi soal wajib diisi.'];
        }

        if ($poin === false || $poin <= 0) {
            return ['error' => 'Kolom poin harus berupa angka bulat lebih dari 0.'];
        }

        if ($tipe === 'esai') {
            return [
                'error' => null,
                'data' => [
                    'kategori_id' => $kategoriId,
                    'tipe' => 'esai',
                    'isi' => $isi,
                    'poin' => $poin,
                    'rubrik' => ($row['rubrik'] ?? '') !== '' ? $row['rubrik'] : null,
                    'opsi' => [],
                ],
            ];
        }

        if (! in_array($tipe, ['pg', 'pg_kompleks'], true)) {
            return ['error' => "Tipe soal '{$tipe}' tidak didukung."];
        }

        $opsiLabels = ['a', 'b', 'c', 'd'];
        $opsiRows = [];
        $kunciLetters = collect(explode(',', Str::lower($row['kunci'] ?? '')))
            ->map(fn ($k) => trim($k))
            ->filter()
            ->unique()
            ->values();

        if ($kunciLetters->isEmpty()) {
            return ['error' => 'Kunci jawaban wajib diisi untuk soal pilihan.'];
        }

        foreach ($opsiLabels as $label) {
            $teks = $row["opsi_{$label}"] ?? '';
            if ($teks !== '') {
                $opsiRows[] = [
                    'isi' => $teks,
                    'benar' => $kunciLetters->contains($label),
                ];
            }
        }

        if (count($opsiRows) < 2) {
            return ['error' => 'Minimal harus ada 2 opsi jawaban.'];
        }

        if (! collect($opsiRows)->contains('benar', true)) {
            return ['error' => 'Kunci jawaban tidak cocok dengan opsi yang tersedia.'];
        }

        return [
            'error' => null,
            'data' => [
                'kategori_id' => $kategoriId,
                'tipe' => $tipe,
                'isi' => $isi,
                'poin' => $poin,
                'rubrik' => null,
                'opsi' => $opsiRows,
            ],
        ];
    }
}