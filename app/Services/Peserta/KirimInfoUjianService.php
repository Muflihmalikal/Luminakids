<?php

namespace App\Services\Peserta;

use App\Mail\InfoUjianWaliMail;
use App\Models\Pendaftaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class KirimInfoUjianService
{
    /**
     * @param  Collection<int, Pendaftaran>  $pendaftarans
     */
    public function kirimJikaLunas(
        Collection $pendaftarans,
        ?string $emailWali,
        string $namaPeserta,
        string $kodePeserta,
        ?string $grupWaUrl,
    ): bool {
        $lunasItems = $pendaftarans
            ->filter(fn (Pendaftaran $pendaftaran) => $pendaftaran->isLunas())
            ->map(fn (Pendaftaran $pendaftaran) => [
                'bidang' => (string) data_get($pendaftaran, 'kategori.nama', 'Kategori #' . $pendaftaran->kategori_id),
                'token' => (string) ($pendaftaran->token ?? '-'),
                'jadwal' => (string) (
                    data_get($pendaftaran, 'kategori.jadwal_label')
                    ?? data_get($pendaftaran, 'kategori.tanggal_ujian')
                    ?? 'Sesuai Jadwal Resmi'
                ),
            ])
            ->values()
            ->all();

        if ($lunasItems === [] || blank($emailWali) || blank($grupWaUrl)) {
            return false;
        }

        Mail::to($emailWali)->send(new InfoUjianWaliMail(
            namaPeserta: $namaPeserta,
            kodePeserta: $kodePeserta,
            itemsLomba: $lunasItems,
            grupWaUrl: $grupWaUrl,
        ));

        return true;
    }
}