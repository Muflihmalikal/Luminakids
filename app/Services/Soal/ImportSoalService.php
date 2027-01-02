<?php

namespace App\Services\Soal;

use App\Models\Kategori;
use App\Models\Soal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class ImportSoalService
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{errors: array<int, array{baris: int, pesan: string}>, summary: array{berhasil: int, gagal: int}}
     */
    public function import(UploadedFile $file, array $options = []): array
    {
        $ext = Str::lower((string) $file->getClientOriginalExtension());
        if ($ext === 'xlsx') {
            return $this->importXlsx($file, $options);
        }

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

        $fallbackKategoriId = isset($options['kategori_id']) && (int) $options['kategori_id'] > 0
            ? (int) $options['kategori_id']
            : (int) ($kategoriMap->first() ?? 0);
        $fallbackKategoriId = $fallbackKategoriId > 0 ? $fallbackKategoriId : null;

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

            $validated = $this->validateRow($row, $kategoriMap, $fallbackKategoriId);
            if ($validated['error'] !== null) {
                $errors[] = ['baris' => $lineNumber, 'pesan' => $validated['error']];

                continue;
            }

            $rowsToInsert[] = $validated['data'];
        }

        fclose($handle);

        return $this->persistRows($rowsToInsert, $errors);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{errors: array<int, array{baris: int, pesan: string}>, summary: array{berhasil: int, gagal: int}}
     */
    private function importXlsx(UploadedFile $file, array $options = []): array
    {
        $reader = new XlsxReader;
        $reader->open($file->getRealPath());

        try {
            $targetSheet = null;
            $firstSheet = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($firstSheet === null) {
                    $firstSheet = $sheet;
                }
                if (Str::lower(trim($sheet->getName())) === 'soal') {
                    $targetSheet = $sheet;
                    break;
                }
            }

            $sheetToRead = $targetSheet ?? $firstSheet;
            if ($sheetToRead === null) {
                return [
                    'errors' => [['baris' => 0, 'pesan' => 'Sheet pada file XLSX tidak ditemukan.']],
                    'summary' => ['berhasil' => 0, 'gagal' => 1],
                ];
            }

            $kategoriMap = Kategori::pluck('id', 'nama')
                ->mapWithKeys(fn ($id, $nama) => [Str::lower(trim((string) $nama)) => $id]);

            $fallbackKategoriId = isset($options['kategori_id']) && (int) $options['kategori_id'] > 0
                ? (int) $options['kategori_id']
                : (int) ($kategoriMap->first() ?? 0);
            $fallbackKategoriId = $fallbackKategoriId > 0 ? $fallbackKategoriId : null;

            $headers = [];
            $errors = [];
            $rowsToInsert = [];
            $lineNumber = 0;

            foreach ($sheetToRead->getRowIterator() as $rowObj) {
                $lineNumber++;
                $cells = array_map(function ($v): string {
                    if ($v instanceof \DateTimeInterface) {
                        return trim($v->format('Y-m-d H:i:s'));
                    }

                    if (is_scalar($v) || $v === null) {
                        return trim((string) $v);
                    }

                    return '';
                }, $rowObj->toArray());

                if ($headers === []) {
                    if (count(array_filter($cells, fn ($v) => $v !== '')) === 0) {
                        continue;
                    }
                    $headers = array_map(
                        fn ($col) => Str::of($col)->lower()->toString(),
                        $cells
                    );

                    continue;
                }

                if (count(array_filter($cells, fn ($v) => $v !== '')) === 0) {
                    continue;
                }

                $row = [];
                foreach ($headers as $idx => $key) {
                    if ($key !== '') {
                        $row[$key] = $cells[$idx] ?? '';
                    }
                }

                $validated = $this->validateRow($row, $kategoriMap, $fallbackKategoriId);
                if ($validated['error'] !== null) {
                    $errors[] = ['baris' => $lineNumber, 'pesan' => $validated['error']];

                    continue;
                }

                $rowsToInsert[] = $validated['data'];
            }

            if ($headers === []) {
                return [
                    'errors' => [['baris' => 0, 'pesan' => 'File XLSX kosong.']],
                    'summary' => ['berhasil' => 0, 'gagal' => 1],
                ];
            }

            return $this->persistRows($rowsToInsert, $errors);
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rowsToInsert
     * @param  array<int, array{baris: int, pesan: string}>  $errors
     * @return array{errors: array<int, array{baris: int, pesan: string}>, summary: array{berhasil: int, gagal: int}}
     */
    private function persistRows(array $rowsToInsert, array $errors): array
    {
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
    private function validateRow(array $row, $kategoriMap, ?int $fallbackKategoriId): array
    {
        $kategoriKey = Str::lower($row['kategori'] ?? '');
        $kategoriId = $kategoriKey !== ''
            ? $kategoriMap->get($kategoriKey)
            : $fallbackKategoriId;

        if (! $kategoriId) {
            return ['error' => "Kategori '{$kategoriKey}' tidak ditemukan."];
        }

        $tipe = Str::lower($row['tipe'] ?? '');
        $pertanyaan = $row['pertanyaan'] ?? '';
        $isi = $pertanyaan !== '' ? $pertanyaan : ($row['isi'] ?? '');
        $poinRaw = $row['poin'] ?? null;
        $poin = is_numeric($poinRaw) && (float) $poinRaw == (int) $poinRaw ? (int) $poinRaw : false;

        if ($isi === '') {
            return ['error' => 'Kolom pertanyaan/isi soal wajib diisi.'];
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

        $opsiLabels = ['a', 'b', 'c', 'd', 'e'];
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