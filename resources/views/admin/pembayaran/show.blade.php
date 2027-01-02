@extends('layouts.admin')

@section('content')
<div class="container py-4" style="max-width: 1140px;">
    <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-link px-0 mb-3 d-inline-flex align-items-center" style="min-height: 44px;">
        &larr; Kembali ke Daftar Transaksi
    </a>

    @if (session('status'))
        <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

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

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h1 class="h5 mb-1">Invoice #{{ $invoice->order_id }}</h1>
                            <div class="text-muted">Peserta: {{ $invoice->peserta->nama ?? '-' }}</div>
                        </div>
                        <span class="badge {{ $badgeClass }}">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Status: {{ $badgeLabel }}
                        </span>
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Paket</dt>
                        <dd class="col-sm-8">{{ $invoice->paket->nama ?? '-' }}</dd>
                        <dt class="col-sm-4">Batas Waktu</dt>
                        <dd class="col-sm-8">{{ $invoice->kedaluwarsa_pada ? \Illuminate\Support\Carbon::parse($invoice->kedaluwarsa_pada)->format('d M Y H:i') : '-' }}</dd>
                        <dt class="col-sm-4">Catatan Admin</dt>
                        <dd class="col-sm-8">{{ $invoice->catatan_admin ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h2 class="h6 mb-3">Tindak Lanjut Admin</h2>
                    <form method="POST" action="{{ route('admin.pembayaran.tindak-lanjut', $invoice) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="aksi" class="form-label">Tindakan</label>
                            <select id="aksi" name="aksi" class="form-select @error('aksi') is-invalid @enderror" style="min-height: 44px;" required>
                                <option value="catatan_saja">Catat Hasil Pemeriksaan</option>
                                <option value="verifikasi_lunas">Verifikasi Lunas</option>
                                <option value="tolak_gagal">Tandai Gagal</option>
                                <option value="tandai_kedaluwarsa">Tandai Kedaluwarsa</option>
                            </select>
                            @error('aksi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="catatan_admin" class="form-label">Catatan Pemeriksaan</label>
                            <textarea id="catatan_admin" name="catatan_admin" rows="4" class="form-control @error('catatan_admin') is-invalid @enderror" required>{{ old('catatan_admin', $invoice->catatan_admin) }}</textarea>
                            @error('catatan_admin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100" style="min-height: 44px;">
                            Simpan Tindakan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection