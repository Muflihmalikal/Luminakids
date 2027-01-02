@extends('layouts.app')

@section('content')
@php
    $isKedaluwarsa = $isKedaluwarsa ?? ($invoice->status === \App\Enums\StatusPembayaran::Kedaluwarsa);
    $isGagal = $invoice->status === \App\Enums\StatusPembayaran::Gagal;
    $tutupForm = $isLunas || $isKedaluwarsa;
    $badgeClass = match (true) {
        $isLunas => 'text-bg-success',
        $isKedaluwarsa => 'text-bg-secondary',
        $isGagal => 'text-bg-danger',
        default => 'text-bg-warning',
    };
    $badgeIcon = match (true) {
        $isLunas => 'bi-check-circle',
        $isKedaluwarsa => 'bi-hourglass-bottom',
        $isGagal => 'bi-x-circle',
        default => 'bi-hourglass-split',
    };
@endphp

<div class="container pt-2 pb-4" style="max-width: 1140px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ url('/') }}" class="small text-decoration-none link-primary fw-medium">
            ← Kembali ke Beranda
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Pembayaran Lomba</h1>
                <p class="text-muted mb-0">
                    Invoice #{{ $invoice->kode ?? $invoice->order_id ?? $invoice->id }} · Total Tagihan: <strong>{{ $nominalFormat }}</strong>
                </p>
                @if ($invoice->kedaluwarsa_pada)
                    <p class="small text-muted mb-0 mt-1">
                        Batas pembayaran: <strong>{{ $invoice->kedaluwarsa_pada->translatedFormat('d M Y H:i') }} WIB</strong>
                    </p>
                @endif
            </div>
            <span class="badge rounded-pill {{ $badgeClass }} px-3 py-2">
                <i class="bi {{ $badgeIcon }} me-1" aria-hidden="true"></i>
                Status: {{ $statusLabel }}
            </span>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        <div class="col-12 {{ $tutupForm ? 'col-lg-12' : 'col-lg-7' }}">
            @unless ($tutupForm)
                <form id="form-konfirmasi-pembayaran" method="POST" action="{{ route('peserta.pembayaran.store', $invoice) }}" enctype="multipart/form-data">
                    @csrf

                    @foreach ($daftarMetode as $kodeMetode => $grup)
                        <div class="card border-0 shadow-sm rounded-4 mb-2">
                            <div class="card-body p-3">
                                <h2 class="h6 mb-1">{{ $grup['label'] }}</h2>
                                <p class="small text-muted mb-2">{{ $grup['ringkasan'] }}</p>

                                <div class="row g-2">
                                    @foreach ($grup['kanal'] as $kodeKanal => $kanal)
                                        @php $checked = ($metodeAktif === $kodeMetode && $kanalAktif === $kodeKanal); @endphp
                                        <div class="col-12 col-md-6">
                                            <label class="border rounded-3 px-3 py-2 d-flex align-items-start gap-2 w-100" style="min-height: 44px; cursor: pointer;">
                                                <input
                                                    type="radio"
                                                    name="kanal_pembayaran"
                                                    value="{{ $kodeKanal }}"
                                                    class="form-check-input mt-1"
                                                    data-metode="{{ $kodeMetode }}"
                                                    @checked($checked)
                                                    onchange="document.getElementById('metode_pembayaran_input').value = this.dataset.metode"
                                                >
                                                <span>
                                                    <strong class="d-block">{{ $kanal['label'] }}</strong>
                                                    <small class="text-muted">{{ $kanal['tujuan'] }}</small>
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <input type="hidden" id="metode_pembayaran_input" name="metode_pembayaran" value="{{ $metodeAktif }}">
                </form>
            @endunless

            <div class="card border-0 shadow-sm rounded-4 {{ $tutupForm ? '' : 'mt-2' }}">
                <div class="card-body p-4">
                    <h2 class="h6 mb-2">Akses Ujian & Grup</h2>
                    @if ($isLunas)
                        <div class="alert alert-success mb-3" role="status">
                            Pembayaran untuk invoice ini sudah <strong>Lunas</strong>. Kamu tidak perlu mengirim konfirmasi pembayaran lagi.
                        </div>
                        <p class="mb-0">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                            Pembayaran lunas. Token ujian, jadwal, dan tautan grup WhatsApp sudah aktif.
                        </p>
                    @elseif ($isKedaluwarsa)
                        <div class="alert alert-secondary mb-3" role="alert">
                            Batas waktu pembayaran sudah lewat. Invoice ini <strong>Kedaluwarsa</strong> dan tidak dapat dibayar lagi.
                        </div>
                        <p class="text-muted mb-0">
                            <i class="bi bi-hourglass-bottom me-1" aria-hidden="true"></i>
                            Silakan daftar ulang untuk mendapatkan invoice baru.
                        </p>
                    @elseif ($isGagal)
                        <div class="alert alert-danger mb-3" role="alert">
                            Pembayaran sebelumnya <strong>Gagal</strong>. Kamu bisa memilih ulang metode dan mengunggah bukti bayar baru.
                        </div>
                        <p class="text-muted mb-0">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            Token ujian, jadwal, dan tautan grup WhatsApp tampil setelah pembayaran diverifikasi lunas oleh admin.
                        </p>
                    @else
                        <p class="text-muted mb-0">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            Token ujian, jadwal, dan tautan grup WhatsApp tampil setelah pembayaran diverifikasi lunas oleh admin.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        @unless ($tutupForm)
            <div class="col-12 col-lg-5">
                <div class="sticky-lg-top" style="top: 1.25rem; z-index: 10;">
                    <div class="card border-0 shadow-sm rounded-4 mb-3">
                        <div class="card-body p-4">
                            <h2 class="h6 mb-1">Konfirmasi Pembayaran</h2>
                            <p class="small text-muted mb-3">
                                Setelah transfer, isi catatan dan unggah bukti bayar agar admin bisa memverifikasi.
                            </p>

                            <label for="catatan_transfer" class="form-label">Catatan pengirim (opsional)</label>
                            <input
                                id="catatan_transfer"
                                name="catatan_transfer"
                                form="form-konfirmasi-pembayaran"
                                type="text"
                                class="form-control mb-3"
                                value="{{ old('catatan_transfer', $invoice->catatan_transfer) }}"
                                style="min-height: 44px;"
                            >

                            <label for="bukti_pembayaran" class="form-label">Unggah bukti bayar (JPG, PNG, PDF)</label>
                            <input
                                id="bukti_pembayaran"
                                name="bukti_pembayaran"
                                form="form-konfirmasi-pembayaran"
                                type="file"
                                class="form-control mb-3"
                                style="min-height: 44px;"
                            >

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                                <small class="text-muted">Status akan tetap Menunggu sampai diverifikasi admin.</small>
                                <button type="submit" form="form-konfirmasi-pembayaran" class="btn btn-primary px-4" style="min-height: 44px;">
                                    Kirim Konfirmasi Pembayaran
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <h2 class="h6 mb-2">Instruksi Pembayaran</h2>
                            @if ($instruksiAktif)
                                <p class="mb-1"><strong>Metode:</strong> {{ $instruksiAktif['label'] }}</p>
                                <p class="mb-1"><strong>Tujuan:</strong> {{ $instruksiAktif['tujuan'] }}</p>
                                <p class="mb-3"><strong>Nominal:</strong> {{ $nominalFormat }}</p>
                                <ol class="ps-3 mb-0">
                                    @foreach ($instruksiAktif['instruksi'] as $langkah)
                                        <li class="mb-1">{{ $langkah }}</li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endunless
    </div>
</div>
@endsection