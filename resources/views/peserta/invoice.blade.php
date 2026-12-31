@extends('layouts.app')

@section('title', 'Invoice Pendaftaran — Lumina Kids')

@section('content')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h1 class="h3 mb-1">Invoice Pendaftaran</h1>
                    <p class="text-muted mb-0">No. Pesanan: {{ $invoice->order_id }}</p>
                </div>
                <span class="badge {{ $statusLabel['kelas'] }} fs-6 px-3 py-2">
                    Status: {{ $statusLabel['teks'] }}
                </span>
            </div>
        </div>
    </div>

    @if ($invoice->status === 'menunggu')
        <div class="alert alert-warning mb-4" role="alert">
            Silakan selesaikan pembayaran sesuai <strong>Total Bayar</strong> sebelum batas waktu agar pendaftaranmu terkonfirmasi.
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="small text-muted">Nama Peserta</div>
                    <div class="fw-semibold">{{ $invoice->peserta?->user?->name ?? '-' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="small text-muted">Paket Dipilih</div>
                    <div class="fw-semibold">{{ $invoice->paket?->nama ?? 'Pilihan Kategori' }}</div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="small text-muted">Tanggal Dibuat</div>
                    <div class="fw-semibold">
                        {{ optional($invoice->created_at)->locale('id')->translatedFormat('d F Y') ?? '-' }}
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori</th>
                            <th class="text-end">Harga Asli</th>
                            <th class="text-end">Diskon</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->pendaftaran as $item)
                            @php
                                $hargaAsli = (float) ($item->kategori?->harga ?? $item->kategori?->biaya ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $item->kategori?->nama ?? 'Kategori #'.$item->kategori_id }}</td>
                                <td class="text-end">Rp {{ number_format($hargaAsli, 0, ',', '.') }}</td>
                                <td class="text-end">Rp 0</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($hargaAsli, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada rincian kategori pada invoice ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <hr class="my-4">

            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Diskon</span>
                        <span>- Rp {{ number_format((float) $invoice->diskon, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2">
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-3">
        @if ($invoice->status === 'menunggu')
            <a href="#" class="btn btn-success d-inline-flex align-items-center px-4" style="min-height: 44px;">
                Lanjutkan Pembayaran
            </a>
        @endif
        <a href="{{ route('beranda') }}" class="btn btn-outline-secondary d-inline-flex align-items-center px-4" style="min-height: 44px;">
            Kembali ke Beranda
        </a>
        @if (\Illuminate\Support\Facades\Route::has('peserta.dashboard'))
            <a href="{{ route('peserta.dashboard') }}" class="btn btn-primary d-inline-flex align-items-center px-4" style="min-height: 44px;">
                Ke Dashboard Peserta
            </a>
        @endif
    </div>
@endsection