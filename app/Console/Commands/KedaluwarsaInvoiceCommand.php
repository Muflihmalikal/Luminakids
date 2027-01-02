<?php

namespace App\Console\Commands;

use App\Services\Pembayaran\InvoiceKedaluwarsaService;
use Illuminate\Console\Command;

class KedaluwarsaInvoiceCommand extends Command
{
    protected $signature = 'invoice:kedaluwarsa';

    protected $description = 'Tandai invoice berstatus menunggu yang melewati batas waktu menjadi kedaluwarsa';

    public function handle(InvoiceKedaluwarsaService $service): int
    {
        $jumlah = $service->prosesSemuaKedaluwarsa();

        $this->info("Invoice kedaluwarsa diperbarui: {$jumlah}");

        return self::SUCCESS;
    }
}