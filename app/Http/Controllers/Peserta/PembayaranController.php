<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Peserta\SimpanMetodePembayaranRequest;
use App\Models\Invoice;
use App\Services\Pembayaran\InvoiceKedaluwarsaService;
use App\Services\Pembayaran\MetodePembayaranManualService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly MetodePembayaranManualService $metodeService,
        private readonly InvoiceKedaluwarsaService $kedaluwarsaService,
    ) {}

    public function show(Invoice $invoice): View
    {
        $invoice->loadMissing('peserta');
        $pemilikUserId = $invoice->peserta?->user_id;
        abort_unless($pemilikUserId !== null && (int) $pemilikUserId === (int) Auth::id(), 403);

        $invoice = $this->kedaluwarsaService->tandaiJikaKedaluwarsa($invoice);

        $daftarMetode = $this->metodeService->daftarMetode();
        $metodeAktif = (string) old('metode_pembayaran', $invoice->metode ?? 'qris');
        if (! isset($daftarMetode[$metodeAktif])) {
            $metodeAktif = (string) array_key_first($daftarMetode);
        }

        $kanalTersedia = array_keys($daftarMetode[$metodeAktif]['kanal'] ?? []);
        $kanalAktif = (string) old('kanal_pembayaran', $kanalTersedia[0] ?? 'qris_statis');
        if (! in_array($kanalAktif, $kanalTersedia, true)) {
            $kanalAktif = (string) ($kanalTersedia[0] ?? '');
        }

        $nominalAngka = (float) ($invoice->total ?? 50000);
        $nominalFormat = 'Rp'.number_format($nominalAngka, 0, ',', '.');

        $instruksiAktif = $kanalAktif !== '' && isset($daftarMetode[$metodeAktif]['kanal'][$kanalAktif])
            ? $this->metodeService->ambilDetailKanal($metodeAktif, $kanalAktif, $nominalFormat)
            : null;

        $statusEnum = $invoice->status instanceof StatusPembayaran
            ? $invoice->status
            : StatusPembayaran::tryFrom((string) $invoice->status);

        $isLunas = $statusEnum?->isLunas() ?? false;
        $isKedaluwarsa = $statusEnum?->isKedaluwarsa() ?? false;

        return view('peserta.pembayaran.show', [
            'invoice' => $invoice,
            'nominalFormat' => $nominalFormat,
            'daftarMetode' => $daftarMetode,
            'metodeAktif' => $metodeAktif,
            'kanalAktif' => $kanalAktif,
            'instruksiAktif' => $instruksiAktif,
            'statusEnum' => $statusEnum,
            'statusLabel' => $statusEnum?->label() ?? (string) $invoice->status,
            'isLunas' => $isLunas,
            'isKedaluwarsa' => $isKedaluwarsa,
        ]);
    }

    public function store(SimpanMetodePembayaranRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('peserta');
        $pemilikUserId = $invoice->peserta?->user_id;
        abort_unless($pemilikUserId !== null && (int) $pemilikUserId === (int) $request->user()?->id, 403);

        $invoice = $this->kedaluwarsaService->tandaiJikaKedaluwarsa($invoice);

        $statusAwal = $invoice->status instanceof StatusPembayaran
            ? $invoice->status
            : StatusPembayaran::tryFrom((string) $invoice->status);

        if ($statusAwal?->isKedaluwarsa()) {
            return redirect()
                ->route('peserta.pembayaran.show', $invoice)
                ->with('error', 'Batas waktu pembayaran sudah lewat. Invoice telah kedaluwarsa.');
        }

        $detail = $this->metodeService->ambilDetailKanal(
            $request->string('metode_pembayaran')->toString(),
            $request->string('kanal_pembayaran')->toString(),
        );

        $buktiPath = $request->hasFile('bukti_pembayaran')
            ? $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public')
            : null;

        $sudahLunas = false;
        $sudahKedaluwarsa = false;

        DB::transaction(function () use ($invoice, $detail, $buktiPath, &$sudahLunas, &$sudahKedaluwarsa): void {
            $terkunci = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->first();

            if (! $terkunci) {
                return;
            }

            $statusSekarang = $terkunci->status instanceof StatusPembayaran
                ? $terkunci->status
                : StatusPembayaran::tryFrom((string) $terkunci->status);

            if ($statusSekarang?->isLunas()) {
                $sudahLunas = true;

                return;
            }

            if ($statusSekarang === StatusPembayaran::Menunggu && $terkunci->kedaluwarsa_pada && $terkunci->kedaluwarsa_pada->lte(now())) {
                $terkunci->update(['status' => StatusPembayaran::Kedaluwarsa]);
                $sudahKedaluwarsa = true;

                return;
            }

            if ($statusSekarang?->isKedaluwarsa()) {
                $sudahKedaluwarsa = true;

                return;
            }

            $payload = [
                'metode' => $detail['metode'],
                'status' => StatusPembayaran::Menunggu,
            ];

            if ($buktiPath !== null) {
                $payload['bukti_pembayaran'] = $buktiPath;
            }

            $terkunci->update($payload);
        });

        if ($sudahKedaluwarsa) {
            return redirect()
                ->route('peserta.pembayaran.show', $invoice)
                ->with('error', 'Batas waktu pembayaran sudah lewat. Invoice telah kedaluwarsa.');
        }

        $pesan = $sudahLunas
            ? 'Invoice ini sudah berstatus lunas; perubahan metode tidak mengubah status pembayaran.'
            : 'Metode pembayaran tersimpan (kanal: '.$detail['label'].'). Menunggu verifikasi manual admin.';

        return redirect()
            ->route('peserta.pembayaran.show', $invoice)
            ->with('status', $pesan);
    }
}