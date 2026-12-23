@extends('layouts.app')

@section('title', 'Verifikasi Email - Lumina Kids')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-2">Verifikasi Email Anda</h4>
                <p class="text-muted small mb-3">
                    Kami telah mengirimkan tautan verifikasi ke email Anda. Silakan cek kotak masuk (atau folder spam) sebelum melanjutkan.
                </p>

                @if (session('status'))
                    <div class="alert alert-success small" role="alert">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">Kirim Ulang Link Verifikasi</button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="d-inline ms-2">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection