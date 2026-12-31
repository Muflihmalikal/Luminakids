<?php

namespace App\Services\Pembayaran;

use App\Models\Invoice;
use Illuminate\Support\Collection;

class InvoiceService
{
    public function __construct(
        private readonly HargaService $hargaService,
    ) {}

    /**
     * @param  Collection<int, object>  $kategoriList
     */
    public function sinkronkanRingkasan(Invoice $invoice, Collection $kategoriList, string $paketKode): Invoice
    {
        $ringkasan = $this->hargaService->hitung($kategoriList, $paketKode);

        $invoice->update([
            'subtotal' => $ringkasan['subtotal'],
            'diskon' => $ringkasan['diskon'],
            'total' => $ringkasan['total'],
            'status' => $invoice->status ?: 'menunggu',
        ]);

        return $invoice->refresh();
    }
}
