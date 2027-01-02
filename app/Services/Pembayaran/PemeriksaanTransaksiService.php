<?php

namespace App\Services\Pembayaran;

use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PemeriksaanTransaksiService
{
    public function daftarBermasalah(?string $filterStatus = null, ?string $cari = null): LengthAwarePaginator
    {
        $query = Invoice::query()
            ->with(['peserta', 'paket'])
            ->whereIn('status', [
                StatusPembayaran::Menunggu->value,
                StatusPembayaran::Gagal->value,
                StatusPembayaran::Kedaluwarsa->value,
            ]);

        if ($filterStatus !== null && $filterStatus !== '') {
            $query->where('status', $filterStatus);
        }

        if ($cari !== null && trim($cari) !== '') {
            $keyword = '%'.trim($cari).'%';
            $query->where(function ($sub) use ($keyword) {
                $sub->where('order_id', 'like', $keyword)
                    ->orWhereHas('peserta', function ($pesertaQuery) use ($keyword) {
                        $pesertaQuery->where('nama', 'like', $keyword)
                            ->orWhere('sekolah', 'like', $keyword);
                    });
            });
        }

        return $query->latest('updated_at')->paginate(15)->withQueryString();
    }

    public function prosesTindakLanjut(Invoice $invoice, User $admin, string $aksi, string $catatanAdmin): Invoice
    {
        return DB::transaction(function () use ($invoice, $admin, $aksi, $catatanAdmin) {
            $statusSebelum = $invoice->status instanceof StatusPembayaran
                ? $invoice->status->value
                : (string) $invoice->status;

            $statusSesudah = match ($aksi) {
                'verifikasi_lunas' => StatusPembayaran::Lunas->value,
                'tolak_gagal' => StatusPembayaran::Gagal->value,
                'tandai_kedaluwarsa' => StatusPembayaran::Kedaluwarsa->value,
                'catatan_saja' => $statusSebelum,
            };

            $payload = [
                'status' => $statusSesudah,
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('invoice', 'catatan_admin')) {
                $payload['catatan_admin'] = $catatanAdmin;
            }

            if (Schema::hasColumn('invoice', 'diperiksa_oleh')) {
                $payload['diperiksa_oleh'] = $admin->id;
            }

            if (Schema::hasColumn('invoice', 'diperiksa_pada')) {
                $payload['diperiksa_pada'] = now();
            }

            $invoice->update($payload);

            $this->catatAudit($invoice, $admin, $aksi, $statusSebelum, $statusSesudah, $catatanAdmin);

            return $invoice->fresh(['peserta', 'paket']);
        });
    }

    private function catatAudit(
        Invoice $invoice,
        User $admin,
        string $aksi,
        string $statusSebelum,
        string $statusSesudah,
        string $catatanAdmin
    ): void {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        $row = [
            'user_id' => $admin->id,
            'aksi' => 'pembayaran_'.$aksi,
            'target_type' => Invoice::class,
            'target_id' => $invoice->id,
            'deskripsi' => json_encode([
                'order_id' => $invoice->order_id,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusSesudah,
                'catatan_admin' => $catatanAdmin,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumnListing('audit_logs');
        $filtered = array_intersect_key($row, array_flip($columns));

        if ($filtered !== []) {
            DB::table('audit_logs')->insert($filtered);
        }
    }
}
