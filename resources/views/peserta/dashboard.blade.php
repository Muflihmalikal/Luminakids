@extends('layouts.app')

@section('title', 'Dashboard Peserta — Lumina Kids')
@section('tanpa-navbar', true)

@section('navbar-peserta')
    <nav class="navbar bg-white border-bottom py-2">
        <div class="container-fluid px-2 px-md-3 d-flex align-items-center justify-content-between">
            <a class="navbar-brand d-flex align-items-center m-0 p-0" href="{{ route('peserta.dashboard') }}">
                <img src="{{ asset('images/logo.png') }}" alt="Lumina Kids" height="48">
            </a>

            <div class="d-flex align-items-center gap-3">
                <span class="fw-semibold text-navy small">
                    Halo, {{ auth()->user()->name ?? (optional($pendaftaranUtama)->nama_peserta ?? 'Peserta') }}
                </span>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm px-3">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h1 class="h2 mb-1">Dashboard Peserta</h1>
                    <p class="text-secondary mb-0">
                        ID Peserta: <span class="fw-semibold text-navy">{{ optional($pendaftaranUtama)->peserta_id ?? '-' }}</span>
                    </p>
                </div>

                @if ($isLunas)
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fs-6">
                        <i class="bi bi-check-circle me-1"></i>Pembayaran Lunas
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-6">
                        <i class="bi bi-clock me-1"></i>Menunggu Pembayaran Lunas
                    </span>
                @endif
            </div>

            @unless ($isLunas)
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-lock-fill"></i>
                    <div>Token ujian, jadwal pengerjaan, dan tautan grup WhatsApp hanya tampil setelah pembayaran lunas.</div>
                </div>
            @endunless

            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 text-navy mb-3">
                                <i class="bi bi-key me-1"></i>Token Ujian Aktif
                            </h2>

                            @if ($isLunas)
                                <div class="bg-primary-subtle border border-primary-subtle rounded-3 py-3 px-3 text-center token-ujian text-primary mb-2">
                                    {{ optional($pendaftaranUtama)->token ?? '-' }}
                                </div>
                                <p class="small text-secondary mb-0 mt-auto">
                                    Masukkan token ini di halaman persiapan ujian.
                                </p>
                            @else
                                <p class="text-secondary small mb-0 mt-auto">
                                    Terkunci sampai pembayaran lunas.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 text-navy mb-3">
                                <i class="bi bi-calendar-event me-1"></i>Jadwal Ujian Anda
                            </h2>

                            @if ($isLunas)
                                <ul class="list-unstyled small mb-0 vstack gap-2">
                                    @foreach ($pendaftarans as $pendaftaran)
                                        @if ($pendaftaran->isLunas())
                                            <li>
                                                <div class="fw-bold text-navy">
                                                    {{ data_get($pendaftaran, 'kategori.nama', 'Bidang Lomba') }}
                                                </div>
                                                <div class="text-secondary">
                                                    {{ data_get($pendaftaran, 'kategori.jadwal_label', 'Sesuai Jadwal Resmi') }}
                                                </div>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-secondary small mb-0 mt-auto">
                                    Jadwal tampil setelah pembayaran lunas.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 text-success mb-2">
                                <i class="bi bi-whatsapp me-1"></i>Grup WhatsApp Resmi
                            </h2>
                            <p class="small text-secondary mb-3">
                                Khusus info teknis & pengumuman resmi untuk orang tua.
                            </p>

                            <div class="mt-auto">
                                @if ($isLunas && $grupWaUrl)
                                    <a href="{{ $grupWaUrl }}" target="_blank" rel="noopener" class="btn btn-success w-100">
                                        <i class="bi bi-box-arrow-up-right"></i>Gabung Grup WhatsApp
                                    </a>
                                @else
                                    <button type="button" class="btn btn-secondary w-100" disabled>
                                        Tersedia Setelah Lunas
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2 class="h5 text-navy mb-3">Daftar Bidang Lomba</h2>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Bidang Lomba</th>
                                    <th>Jadwal</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pendaftarans as $pendaftaran)
                                    @php($lunasRow = $pendaftaran->isLunas())
                                    <tr>
                                        <td class="fw-bold text-navy">
                                            {{ data_get($pendaftaran, 'kategori.nama', 'Kategori #' . $pendaftaran->kategori_id) }}
                                        </td>
                                        <td class="text-secondary">
                                            {{ $lunasRow ? data_get($pendaftaran, 'kategori.jadwal_label', 'Sesuai Jadwal Resmi') : 'Menunggu Lunas' }}
                                        </td>
                                        <td>
                                            @if ($lunasRow)
                                                <span class="badge bg-primary-subtle text-primary-emphasis">
                                                    <i class="bi bi-play-circle me-1"></i>Siap Dikerjakan
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                                    Belum Lunas
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($bisaUnduh->contains($pendaftaran->id))
                                                <a href="{{ route('peserta.skor.unduh', $pendaftaran->id) }}" class="btn btn-success btn-sm">
                                                    <i class="bi bi-file-earmark-pdf"></i> Unduh Skor (PDF)
                                                </a>
                                            @elseif ($lunasRow)
                                                <a href="{{ route('ujian.persiapan', $pendaftaran->id) }}" class="btn btn-primary btn-sm">
                                                    Persiapan Ujian
                                                </a>
                                            @else
                                                <span class="text-secondary small">Terkunci</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-secondary py-4">
                                            Belum ada pendaftaran bidang lomba.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection