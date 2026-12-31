<?php

namespace App\Services\Pembayaran;

use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function isValidSignature(array $payload, string $serverKey): bool
    {
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function handleNotification(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $grossAmount = $payload['gross_amount'] ?? null;

        return DB::transaction(function () use ($orderId, $transactionStatus, $fraudStatus, $grossAmount) {
            $invoice = Invoice::query()
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                Log::warning('Webhook Midtrans: invoice tidak ditemukan', ['order_id' => $orderId]);

                return ['status' => 'not_found', 'invoice' => null];
            }

            if ($grossAmount !== null && number_format((float) $grossAmount, 2, '.', '') !== (string) $invoice->total) {
                Log::warning('Webhook Midtrans: nominal tidak sesuai', [
                    'order_id' => $orderId,
                    'payload_gross_amount' => $grossAmount,
                    'invoice_total' => $invoice->total,
                ]);

                return ['status' => 'amount_mismatch', 'invoice' => $invoice];
            }

            $targetStatus = $this->mapStatus($transactionStatus, $fraudStatus);

            if ($invoice->status === $targetStatus) {
                Log::info('Webhook Midtrans: status duplikat diabaikan', [
                    'order_id' => $orderId,
                    'status' => $targetStatus->value,
                ]);

                return ['status' => 'ignored_duplicate', 'invoice' => $invoice];
            }

            if ($invoice->status === StatusPembayaran::Lunas && $targetStatus !== StatusPembayaran::Lunas) {
                Log::warning('Webhook Midtrans: percobaan menurunkan status lunas diabaikan', [
                    'order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                ]);

                return ['status' => 'ignored_terminal', 'invoice' => $invoice];
            }

            $updates = [
                'status' => $targetStatus,
            ];

            if ($targetStatus === StatusPembayaran::Lunas && $invoice->waktu_bayar === null) {
                $updates['waktu_bayar'] = now();
            }

            $invoice->update($updates);

            Log::info('Webhook Midtrans: status invoice diperbarui', [
                'order_id' => $orderId,
                'status' => $targetStatus->value,
            ]);

            return ['status' => 'updated', 'invoice' => $invoice->fresh()];
        });
    }

    private function mapStatus(string $transactionStatus, string $fraudStatus): StatusPembayaran
    {
        return match ($transactionStatus) {
            'capture' => $fraudStatus === 'challenge'
                ? StatusPembayaran::Menunggu
                : StatusPembayaran::Lunas,
            'settlement' => StatusPembayaran::Lunas,
            'pending' => StatusPembayaran::Menunggu,
            'expire' => StatusPembayaran::Kedaluwarsa,
            'deny', 'cancel' => StatusPembayaran::Gagal,
            default => StatusPembayaran::Menunggu,
        };
    }
}
