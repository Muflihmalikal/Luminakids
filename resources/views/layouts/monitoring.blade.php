<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Monitoring') — Lumina Kids</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
@php
    $nama = auth()->user()->name ?? 'Stakeholder Pusat';
    $inisial = collect(explode(' ', trim($nama)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: 'ST';

    // [label, nama route, pola aktif, ikon]
    $menu = [
        ['Dashboard Utama', 'monitoring.dashboard', 'monitoring.dashboard', 'grid'],
        ['Pantauan Ujian & Audit', 'monitoring.pantauan', 'monitoring.pantauan*', 'broadcast'],
        ['Rekap Nilai & Juara', 'monitoring.rekap', 'monitoring.rekap*', 'bar-chart'],
        ['Harga Paket & Kategori', 'monitoring.harga-paket', 'monitoring.harga-paket*', 'tag'],
    ];

    // Link admin hanya muncul untuk akun yang juga admin
    $portal = [];
    if (Gate::allows('admin')) {
        if (Route::has('admin.kategori.index')) {
            $portal[] = ['Panel Admin', route('admin.kategori.index'), 'shield-check'];
        }
        if (Route::has('admin.soal.index')) {
            $portal[] = ['Bank Soal & Rubrik', route('admin.soal.index'), 'question-square'];
        }
    }
    $portal[] = ['Beranda Lomba', Route::has('beranda') ? route('beranda') : url('/'), 'mortarboard'];
@endphp

<div class="admin-shell">
    {{-- Sidebar Desktop --}}
    <aside class="admin-sidebar d-none d-lg-flex" aria-label="Navigasi Monitoring">
        <div class="d-flex align-items-center justify-content-between gap-2 px-1 pb-3 mb-3 border-bottom">
            <img src="{{ asset('images/logo.png') }}" alt="Lumina Kids" height="32">
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Monitoring</span>
        </div>

        <nav class="d-flex flex-column gap-1 mb-4">
            <div class="admin-nav-label">Menu Monitoring</div>
            @foreach ($menu as [$label, $route, $pola, $ikon])
                @if (Route::has($route))
                    <a href="{{ route($route) }}" class="admin-nav-link {{ request()->routeIs($pola) ? 'active' : '' }}">
                        <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    </a>
                @else
                    <span class="admin-nav-link is-soon" aria-disabled="true">
                        <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    </span>
                @endif
            @endforeach
        </nav>

        <nav class="d-flex flex-column gap-1 mb-4">
            <div class="admin-nav-label">Portal Terkait</div>
            @foreach ($portal as [$label, $url, $ikon])
                <a href="{{ $url }}" class="admin-nav-link">
                    <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i>
                    <span class="flex-grow-1">{{ $label }}</span>
                    <i class="bi bi-box-arrow-up-right text-secondary" aria-hidden="true"></i>
                </a>
            @endforeach
        </nav>

        <div class="mt-auto pt-3">
            <div class="admin-profile-card">
                <div class="avatar-circle avatar-navy">{{ $inisial }}</div>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="color: var(--lk-navy);">{{ $nama }}</div>
                    <div class="small text-secondary text-truncate">Pengawas &amp; Pimpinan</div>
                </div>
            </div>
        </div>
    </aside>

    {{-- Menu Mobile --}}
    <div class="offcanvas offcanvas-start" tabindex="-1" id="menuMonitoring" aria-label="Menu Monitoring">
        <div class="offcanvas-header border-bottom">
            <span class="fw-bolder fs-5" style="color: var(--lk-navy);">Lumina Kids</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body">
            <nav class="d-flex flex-column gap-1">
                @foreach ($menu as [$label, $route, $pola, $ikon])
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" class="admin-nav-link {{ request()->routeIs($pola) ? 'active' : '' }}">
                            <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
                <hr>
                @foreach ($portal as [$label, $url, $ikon])
                    <a href="{{ $url }}" class="admin-nav-link">
                        <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    {{-- Konten Utama --}}
    <div class="admin-main">
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex flex-wrap align-items-center gap-3">
            <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#menuMonitoring" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="me-auto">
                <h1 class="h5 fw-bold mb-0" style="color: var(--lk-navy);">@yield('heading', 'Monitoring Stakeholder')</h1>
                <small class="text-secondary">@yield('subheading')</small>
            </div>
            <div class="d-flex gap-2">@yield('actions')</div>
        </header>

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