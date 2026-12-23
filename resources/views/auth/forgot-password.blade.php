@extends('layouts.app')

@section('title', 'Lupa Password — Lumina Kids')

@section('content')
<div class="row justify-content-center align-items-center py-3">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold mb-1">Lupa Password</h1>
                    <p class="text-muted small mb-0">
                        Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.
                    </p>
                </div>

                <form method="POST" action="{{ route('password.email') }}">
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

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        Kirim Link Reset Password
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('login') }}" class="small text-muted text-decoration-none">
                        ← Kembali ke Halaman Masuk
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection