@extends('layouts.app')

@section('title', 'Masuk Akun — Lumina Kids')
@section('tanpa-navbar', true)
@section('tanpa-footer', true)

@section('content')
<div class="row justify-content-center py-3 py-md-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="mb-3">
            <a href="{{ url('/') }}" class="text-decoration-none text-secondary small">
                ← Kembali ke Beranda
            </a>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <x-auth-toggle />

                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold mb-1">Masuk Akun</h1>
                    <p class="text-muted small mb-0">
                        Masuk untuk melanjutkan pendaftaran dan akses lomba Lumina Kids.
                    </p>
                </div>

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-medium">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="nama@email.com"
                            class="form-control @error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-medium">Kata Sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="form-control @error('password') is-invalid @enderror"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check m-0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remember"
                                id="remember"
                                {{ old('remember') ? 'checked' : '' }}
                            >
                            <label class="form-check-label small" for="remember">
                                Ingat saya
                            </label>
                        </div>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="small text-decoration-none">
                                Lupa kata sandi?
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        Masuk
                    </button>
                </form>

                <hr class="my-4">

                <div class="text-center small text-muted">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">
                        Daftar Peserta
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection