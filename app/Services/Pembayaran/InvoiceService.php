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
    public function sinkronkanRingkasan(Invoice $invoice, Collection $kategoriList, string $paketKode = ''): Invoice
    {
        if ($invoice->exists && $this->sudahTerkunci($invoice)) {
            return $invoice;
        }

        $ringkasan = $this->hargaService->hitung($kategoriList, $paketKode);

        $invoice->forceFill([
            'subtotal' => $ringkasan['subtotal'],
            'diskon' => $ringkasan['diskon'],
            'total' => $ringkasan['total'],
            'status' => $invoice->status ?: 'menunggu',
        ])->save();

        return $invoice->refresh();
    }

    private function sudahTerkunci(Invoice $invoice): bool
    {
        $status = $invoice->status instanceof \BackedEnum
            ? $invoice->status->value
            : (string) $invoice->status;

        if (in_array(strtolower($status), ['lunas', 'paid', 'settlement', 'capture', 'dibatalkan', 'kadaluarsa'], true)) {
            return true;
        }

        $totalOriginal = $invoice->getOriginal('total');

        return ! $invoice->wasRecentlyCreated
            && $totalOriginal !== null
            && (float) $totalOriginal > 0;
    }
}