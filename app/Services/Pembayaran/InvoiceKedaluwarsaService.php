<?php

namespace App\Services\Pembayaran;

use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class InvoiceKedaluwarsaService
{
    public const DURASI_JAM_DEFAULT = 24;

    public function hitungBatasWaktu(?CarbonInterface $mulai = null, int $jam = self::DURASI_JAM_DEFAULT): CarbonInterface
    {
        return ($mulai ?? now())->copy()->addHours($jam);
    }

    public function tandaiJikaKedaluwarsa(Invoice $invoice): Invoice
    {
        $statusAwal = $invoice->status instanceof StatusPembayaran
            ? $invoice->status
            : StatusPembayaran::tryFrom((string) $invoice->status);

        if ($statusAwal !== StatusPembayaran::Menunggu) {
            return $invoice;
        }

        if ($invoice->kedaluwarsa_pada === null || $invoice->kedaluwarsa_pada->isFuture()) {
            return $invoice;
        }

        return DB::transaction(function () use ($invoice) {
            $terkunci = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->first();

            if (! $terkunci) {
                return $invoice;
            }

            $statusTerkunci = $terkunci->status instanceof StatusPembayaran
                ? $terkunci->status
                : StatusPembayaran::tryFrom((string) $terkunci->status);

            if ($statusTerkunci !== StatusPembayaran::Menunggu) {
                return $terkunci;
            }

            if ($terkunci->kedaluwarsa_pada && $terkunci->kedaluwarsa_pada->lte(now())) {
                $terkunci->update([
                    'status' => StatusPembayaran::Kedaluwarsa,
                ]);
            }

            return $terkunci->fresh() ?? $terkunci;
        });
    }

    public function prosesSemuaKedaluwarsa(): int
    {
        return Invoice::query()
            ->where('status', StatusPembayaran::Menunggu->value)
            ->whereNotNull('kedaluwarsa_pada')
            ->where('kedaluwarsa_pada', '<=', now())
            ->update([
                'status' => StatusPembayaran::Kedaluwarsa->value,
            ]);
    }
}