@extends('layouts.admin')

@section('content')
<div class="container py-4" style="max-width: 1140px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Pemeriksaan Transaksi Bermasalah</h1>
            <p class="text-muted mb-0">Daftar invoice menunggu, gagal, atau kedaluwarsa untuk ditindaklanjuti admin.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <label for="status" class="form-label">Filter Status</label>
            <select id="status" name="status" class="form-select" style="min-height: 44px;">
                <option value="">Semua Bermasalah</option>
                <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                <option value="gagal" @selected($filterStatus === 'gagal')>Gagal</option>
                <option value="kedaluwarsa" @selected($filterStatus === 'kedaluwarsa')>Kedaluwarsa</option>
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label for="q" class="form-label">Cari Order ID / Peserta</label>
            <input id="q" type="text" name="q" value="{{ $cari }}" class="form-control" style="min-height: 44px;" placeholder="Contoh: INV-001 atau nama peserta">
        </div>
        <div class="col-12 col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100" style="min-height: 44px;">Filter</button>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Peserta</th>
                        <th>Status</th>
                        <th>Batas Waktu</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        @php
                            $statusVal = $invoice->status instanceof \App\Enums\StatusPembayaran ? $invoice->status->value : (string) $invoice->status;
                            $badgeClass = match ($statusVal) {
                                'lunas' => 'text-bg-success',
                                'menunggu' => 'text-bg-warning text-dark',
                                'gagal' => 'text-bg-danger',
                                default => 'text-bg-secondary',
                            };
                            $badgeLabel = match ($statusVal) {
                                'lunas' => 'Lunas',
                                'menunggu' => 'Menunggu Bayar',
                                'gagal' => 'Gagal',
                                default => 'Kedaluwarsa',
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $invoice->order_id }}</td>
                            <td>
                                <div class="fw-semibold">{{ $invoice->peserta?->user?->name ?? '-' }}</div>
                                @if ($invoice->peserta?->sekolah)
                                    <div class="small text-muted">{{ $invoice->peserta->sekolah }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $badgeClass }}">
                                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ $badgeLabel }}
                                </span>
                            </td>
                            <td>{{ $invoice->kedaluwarsa_pada ? \Illuminate\Support\Carbon::parse($invoice->kedaluwarsa_pada)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a href="{{ route('admin.pembayaran.show', $invoice) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center justify-content-center px-3" style="min-height: 44px;">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tidak ada transaksi bermasalah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $invoices->links() }}
    </div>
</div>
@endsection