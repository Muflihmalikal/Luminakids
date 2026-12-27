<?php

namespace App\Console\Commands;

use App\Services\Ujian\SesiUjianService;
use Illuminate\Console\Command;

class TutupSesiKedaluwarsa extends Command
{
    protected $signature = 'ujian:tutup-kedaluwarsa';

    protected $description = 'Menutup sesi ujian yang durasinya habis atau jadwal kategorinya sudah ditutup.';

    public function handle(SesiUjianService $sesiService): int
    {
        $jumlah = $sesiService->tutupSemuaKedaluwarsa();
        $this->info("{$jumlah} sesi ujian kedaluwarsa ditutup.");

        return self::SUCCESS;
    }
}