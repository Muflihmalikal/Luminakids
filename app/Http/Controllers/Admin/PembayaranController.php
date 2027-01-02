<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TindakLanjutTransaksiRequest;
use App\Models\Invoice;
use App\Services\Pembayaran\PemeriksaanTransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly PemeriksaanTransaksiService $pemeriksaanService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $cari = $request->string('q')->toString();

        $invoices = $this->pemeriksaanService->daftarBermasalah($status, $cari);

        return view('admin.pembayaran.index', [
            'invoices' => $invoices,
            'filterStatus' => $status,
            'cari' => $cari,
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['peserta', 'paket']);

        return view('admin.pembayaran.show', [
            'invoice' => $invoice,
        ]);
    }

    public function tindakLanjut(TindakLanjutTransaksiRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->pemeriksaanService->prosesTindakLanjut(
            $invoice,
            $request->user(),
            $request->string('aksi')->toString(),
            $request->string('catatan_admin')->toString()
        );

        return redirect()
            ->route('admin.pembayaran.show', $invoice)
            ->with('status', 'Tindakan pemeriksaan transaksi berhasil disimpan dan tercatat.');
    }
}
