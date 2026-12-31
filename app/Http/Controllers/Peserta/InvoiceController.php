<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function show(Request $request, Invoice $invoice): View
    {
        $peserta = $request->user()?->peserta;

        abort_unless(
            $peserta !== null && (int) $invoice->peserta_id === (int) $peserta->id,
            403
        );

        $invoice->load([
            'peserta.user',
            'paket',
            'pendaftaran.kategori',
        ]);

        $statusLabel = match ($invoice->status) {
            'lunas' => ['teks' => 'Lunas', 'kelas' => 'text-bg-success'],
            'kedaluwarsa' => ['teks' => 'Kedaluwarsa', 'kelas' => 'text-bg-secondary'],
            'gagal' => ['teks' => 'Gagal', 'kelas' => 'text-bg-danger'],
            default => ['teks' => 'Menunggu Pembayaran', 'kelas' => 'text-bg-warning'],
        };

        return view('peserta.invoice', [
            'invoice' => $invoice,
            'statusLabel' => $statusLabel,
        ]);
    }
}
