<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ujian') — Lumina Kids</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @stack('styles')
</head>
<body class="ujian-body d-flex flex-column min-vh-100">
    <header class="ujian-topbar">
        <div class="container d-flex justify-content-between align-items-center gap-3">
            <a href="{{ Route::has('peserta.dashboard') ? route('peserta.dashboard') : url('/') }}"
               class="d-inline-flex align-items-center text-decoration-none">
                {{-- Sesuaikan nama file di public/images/ (logo.png atau logo-lumina-kids.png) --}}
                <img src="{{ asset('images/logo.png') }}" alt="Lumina Kids" class="ujian-logo">
            </a>

            @hasSection('aksi')
                <div>
                    @yield('aksi')
                </div>
            @endif
        </div>
    </header>

    <main class="ujian-main container flex-grow-1 py-4 py-md-5">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        {{-- Hapus blok session('status') di atas jika partials/pesan-notifikasi sudah menampilkannya --}}
        @includeIf('partials.pesan-notifikasi')

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>