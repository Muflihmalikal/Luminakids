<?php

namespace App\Services\Ujian;

use App\Models\Pendaftaran;

class TokenService
{
    public function normalisasi(string $token): string
    {
        return strtoupper(trim($token));
    }

    /**
     * @return array{valid: bool, pesan: string|null}
     */
    public function validasiUntukPendaftaran(Pendaftaran $pendaftaran, int $pesertaId, string $inputToken): array
    {
        $input = $this->normalisasi($inputToken);
        $tokenResmi = $this->normalisasi((string) $pendaftaran->token);

        if ($input === '' || $tokenResmi === '') {
            return [
                'valid' => false,
                'pesan' => 'Token ujian tidak valid untuk akun dan kategori ini.',
            ];
        }

        if (hash_equals($tokenResmi, $input)) {
            return ['valid' => true, 'pesan' => null];
        }

        $pendaftaran->loadMissing('kategori');

        $milikKategoriLain = Pendaftaran::with('kategori')
            ->where('peserta_id', $pesertaId)
            ->where('id', '!=', $pendaftaran->id)
            ->whereRaw('UPPER(TRIM(token)) = ?', [$input])
            ->first();

        if ($milikKategoriLain) {
            $namaLain = $milikKategoriLain->kategori?->nama ?? 'lain';
            $namaIni = $pendaftaran->kategori?->nama ?? 'ini';

            return [
                'valid' => false,
                'pesan' => "Token ini milik kategori {$namaLain}, bukan untuk {$namaIni}.",
            ];
        }

        return [
            'valid' => false,
            'pesan' => 'Token ujian tidak valid untuk akun dan kategori ini.',
        ];
    }
}