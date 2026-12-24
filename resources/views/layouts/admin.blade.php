<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin') — Lumina Kids</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
@php
    $badgeMenunggu = $jumlahMenungguInvoice ?? 0;
    $namaAdmin = auth()->user()->name ?? 'Admin Pusat';
    $inisialAdmin = collect(explode(' ', trim($namaAdmin)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: 'AP';

    $urlPembayaran = Route::has('admin.pembayaran.index') ? route('admin.pembayaran.index') : null;
    $urlSoal = Route::has('admin.soal.index') ? route('admin.soal.index') : null;
    $urlKategori = Route::has('admin.kategori.index') ? route('admin.kategori.index') : '#';
    $urlKoreksi = Route::has('admin.koreksi.index') ? route('admin.koreksi.index') : null;
    $urlMonitoring = Route::has('monitoring.dashboard') ? route('monitoring.dashboard') : null;
    $urlBeranda = Route::has('beranda') ? route('beranda') : url('/');
@endphp

<div class="admin-shell">
    {{-- Sidebar Desktop (>= 992px) --}}
    <aside class="admin-sidebar d-none d-lg-flex" aria-label="Navigasi Panel Admin">
        <div class="d-flex align-items-center justify-content-between gap-2 px-1 pb-3 mb-3 border-bottom">
            <a href="{{ $urlKategori }}" class="d-inline-flex align-items-center text-decoration-none">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Lumina Kids"
                     height="32"
                     class="d-inline-block"
                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                <span class="d-none fw-bolder fs-5" style="color: var(--lk-navy);">Lumina Kids</span>
            </a>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Admin</span>
        </div>

        <nav class="d-flex flex-column gap-1 mb-4">
            <div class="admin-nav-label">Menu Utama</div>

            @if ($urlPembayaran)
                <a href="{{ $urlPembayaran }}"
                   class="admin-nav-link {{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                    <span class="flex-grow-1">Verifikasi &amp; Peserta</span>
                    @if ($badgeMenunggu > 0)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            {{ $badgeMenunggu }}
                        </span>
                    @endif
                </a>
            @else
                <span class="admin-nav-link is-soon" aria-disabled="true">
                    <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                    <span class="flex-grow-1">Verifikasi &amp; Peserta</span>
                    @if ($badgeMenunggu > 0)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            {{ $badgeMenunggu }}
                        </span>
                    @endif
                </span>
            @endif

            @if ($urlSoal)
                <a href="{{ $urlSoal }}"
                   class="admin-nav-link {{ request()->routeIs('admin.soal.*') ? 'active' : '' }}">
                    <i class="bi bi-question-square" aria-hidden="true"></i>
                    <span>Bank Soal &amp; Rubrik</span>
                </a>
            @else
                <span class="admin-nav-link is-soon" aria-disabled="true">
                    <i class="bi bi-question-square" aria-hidden="true"></i>
                    <span>Bank Soal &amp; Rubrik</span>
                </span>
            @endif

            <a href="{{ $urlKategori }}"
               class="admin-nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                <i class="bi bi-calendar-event" aria-hidden="true"></i>
                <span>Kategori, Jadwal &amp; WA</span>
            </a>

            @if ($urlKoreksi)
                <a href="{{ $urlKoreksi }}"
                   class="admin-nav-link {{ request()->routeIs('admin.koreksi.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                    <span>Koreksi Esai</span>
                </a>
            @endif
        </nav>

        <nav class="d-flex flex-column gap-1 mb-4">
            <div class="admin-nav-label">Portal Terkait</div>
            @if ($urlMonitoring)
                <a href="{{ $urlMonitoring }}" class="admin-nav-link">
                    <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
                    <span class="flex-grow-1">Monitoring Stakeholder</span>
                    <i class="bi bi-box-arrow-up-right text-secondary" aria-hidden="true"></i>
                </a>
            @endif
            <a href="{{ $urlBeranda }}" class="admin-nav-link">
                <i class="bi bi-mortarboard" aria-hidden="true"></i>
                <span class="flex-grow-1">Beranda Lomba</span>
                <i class="bi bi-box-arrow-up-right text-secondary" aria-hidden="true"></i>
            </a>
        </nav>

        <div class="mt-auto pt-3">
            <div class="admin-profile-card">
                <div class="avatar-circle avatar-navy">{{ $inisialAdmin }}</div>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="color: var(--lk-navy);">{{ $namaAdmin }}</div>
                    <div class="small text-secondary text-truncate">Panitia Lumina Kids</div>
                </div>
            </div>
        </div>
    </aside>

    {{-- Offcanvas Mobile (< 992px) --}}
    <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasAdminMenu" aria-labelledby="offcanvasAdminMenuLabel">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bolder fs-5" id="offcanvasAdminMenuLabel" style="color: var(--lk-navy);">Lumina Kids</span>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Admin</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="d-flex flex-column gap-1 mb-4">
                <div class="admin-nav-label">Menu Utama</div>
                @if ($urlPembayaran)
                    <a href="{{ $urlPembayaran }}"
                       class="admin-nav-link {{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                        <span class="flex-grow-1">Verifikasi &amp; Peserta</span>
                        @if ($badgeMenunggu > 0)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                {{ $badgeMenunggu }}
                            </span>
                        @endif
                    </a>
                @endif
                @if ($urlSoal)
                    <a href="{{ $urlSoal }}"
                       class="admin-nav-link {{ request()->routeIs('admin.soal.*') ? 'active' : '' }}">
                        <i class="bi bi-question-square" aria-hidden="true"></i>
                        <span>Bank Soal &amp; Rubrik</span>
                    </a>
                @endif
                <a href="{{ $urlKategori }}"
                   class="admin-nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-event" aria-hidden="true"></i>
                    <span>Kategori, Jadwal &amp; WA</span>
                </a>
                @if ($urlKoreksi)
                    <a href="{{ $urlKoreksi }}"
                       class="admin-nav-link {{ request()->routeIs('admin.koreksi.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                        <span>Koreksi Esai</span>
                    </a>
                @endif
            </nav>

            <nav class="d-flex flex-column gap-1 mb-4">
                <div class="admin-nav-label">Portal Terkait</div>
                @if ($urlMonitoring)
                    <a href="{{ $urlMonitoring }}" class="admin-nav-link">
                        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
                        <span class="flex-grow-1">Monitoring Stakeholder</span>
                        <i class="bi bi-box-arrow-up-right text-secondary" aria-hidden="true"></i>
                    </a>
                @endif
                <a href="{{ $urlBeranda }}" class="admin-nav-link">
                    <i class="bi bi-mortarboard" aria-hidden="true"></i>
                    <span class="flex-grow-1">Beranda Lomba</span>
                    <i class="bi bi-box-arrow-up-right text-secondary" aria-hidden="true"></i>
                </a>
            </nav>

            <div class="mt-auto admin-profile-card">
                <div class="avatar-circle avatar-navy">{{ $inisialAdmin }}</div>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="color: var(--lk-navy);">{{ $namaAdmin }}</div>
                    <div class="small text-secondary text-truncate">Panitia Lumina Kids</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Konten Utama --}}
    <div class="admin-main">
        @include('partials.admin-topbar')

        <main class="admin-content">
            @include('partials.pesan-notifikasi')
            @yield('content')
        </main>

        @include('partials.footer')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>