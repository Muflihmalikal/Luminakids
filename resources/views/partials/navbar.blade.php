<nav class="navbar navbar-expand-lg navbar-lk sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="{{ url('/') }}">
            <img src="{{ asset('images/logo.png') }}" alt="Lumina Kids" height="40">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        @php
            $sembunyikanMenuTengah = request()->routeIs('peserta.invoice.*', 'peserta.pembayaran.*');
        @endphp

        <div class="collapse navbar-collapse" id="menuUtama">
            @unless ($sembunyikanMenuTengah)
                <ul class="navbar-nav mx-auto gap-lg-4 menu-tengah">
                    <li class="nav-item"><a class="nav-link" href="{{ route('kategori.index') }}">Kategori Lomba</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/#alur-pendaftaran') }}">Alur Pendaftaran</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/#jadwal') }}">Jadwal</a></li>
                </ul>
            @endunless

            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-3 mt-lg-0 {{ $sembunyikanMenuTengah ? 'ms-auto' : '' }}">
                @guest
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        <i class="bi bi-person-check" aria-hidden="true"></i> Daftar Lomba
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-masuk">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign In
                    </a>
                @endguest

                @auth
                    <span class="small text-nowrap">Halo, {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </div>
</nav>