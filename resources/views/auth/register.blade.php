@extends('layouts.app')

@section('title', 'Daftar Peserta — Lumina Kids')

@section('content')
<div class="py-3 py-md-4">
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ url('/') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    <div class="row g-4 align-items-center justify-content-center">
        {{-- Kolom Kiri: Info Pendampingan --}}
        <div class="col-12 col-lg-5">
            <div class="card p-4 bg-white">
                <div class="rounded-4 d-flex align-items-center justify-content-center mb-3 bg-accent-soft"
                     style="height: 220px;">
                    <i class="bi bi-mortarboard-fill" style="font-size: 4rem; color: var(--lk-navy);"></i>
                </div>
                <h2 class="h5 fw-bold mb-2">
                    Pendampingan Orang Tua & Wali
                </h2>
                <p class="mb-0 text-secondary">
                    Satu akun dapat digunakan untuk mendaftarkan siswa SD kelas 1–6,
                    memantau status pembayaran, serta mengunduh skor PDF resmi setelah ujian selesai.
                </p>
            </div>
        </div>

        {{-- Kolom Kanan: Form Registrasi FR-01 --}}
        <div class="col-12 col-lg-7">
            <div class="card p-4 p-md-5 bg-white">
                {{-- Switch Tab Daftar / Masuk --}}
                <div class="p-1 rounded-3 d-flex gap-1 mb-4" style="background-color: var(--lk-muted);">
                    <a href="{{ route('register') }}"
                       class="btn btn-primary flex-fill d-flex align-items-center justify-content-center">
                        Daftar Peserta
                    </a>
                    <a href="{{ url('/login') }}"
                       class="btn btn-masuk flex-fill d-flex align-items-center justify-content-center">
                        Masuk Akun
                    </a>
                </div>

                <h1 class="h4 fw-bold mb-1">Buat Akun Peserta</h1>
                <p class="mb-4 text-secondary">
                    Isi data siswa dan orang tua/wali dengan benar untuk keperluan sertifikat dan akses ujian.
                </p>

                @if ($errors->any())
                    <div class="alert alert-danger rounded-3" role="alert">
                        <strong>Periksa kembali isianmu:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('register.store') }}" method="POST" novalidate>
                    @csrf

                    <h2 class="h6 fw-bold mb-3">Data Siswa</h2>
                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap Siswa</label>
                        <input type="text" id="nama" name="nama"
                               class="form-control @error('nama') is-invalid @enderror"
                               value="{{ old('nama') }}" placeholder="Contoh: Aisyah Putri Ramadhani" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir"
                                   class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                   value="{{ old('tanggal_lahir') }}" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="kelas" class="form-label fw-semibold">Kelas SD</label>
                            <select id="kelas" name="kelas"
                                    class="form-select @error('kelas') is-invalid @enderror" required>
                                <option value="">Pilih Kelas</option>
                                @for ($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected(old('kelas') == $i)>Kelas {{ $i }} SD</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="sekolah" class="form-label fw-semibold">Asal Sekolah</label>
                        <input type="text" id="sekolah" name="sekolah"
                               class="form-control @error('sekolah') is-invalid @enderror"
                               value="{{ old('sekolah') }}" placeholder="Contoh: SDN Menteng 01" required>
                    </div>

                    <h2 class="h6 fw-bold mb-3">Data Orang Tua / Wali</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="nama_wali" class="form-label fw-semibold">Nama Orang Tua / Wali</label>
                            <input type="text" id="nama_wali" name="nama_wali"
                                   class="form-control @error('nama_wali') is-invalid @enderror"
                                   value="{{ old('nama_wali') }}" placeholder="Nama lengkap wali" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="no_wa" class="form-label fw-semibold">No. WhatsApp Orang Tua</label>
                            <input type="tel" id="no_wa" name="no_wa"
                                   class="form-control @error('no_wa') is-invalid @enderror"
                                   value="{{ old('no_wa') }}" placeholder="081234567890" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Orang Tua / Wali</label>
                        <input type="email" id="email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" placeholder="wali@email.com" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Minimal 8 karakter" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="password_confirmation" class="form-label fw-semibold">Ulangi Kata Sandi</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   class="form-control"
                                   placeholder="Ketik ulang kata sandi" required>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input @error('persetujuan_wali') is-invalid @enderror"
                               type="checkbox" value="1" id="persetujuan_wali" name="persetujuan_wali"
                               @checked(old('persetujuan_wali')) required>
                        <label class="form-check-label text-secondary" for="persetujuan_wali">
                            Saya selaku orang tua/wali menyetujui pendaftaran anak saya dan penggunaan data
                            untuk keperluan lomba akademik Lumina Kids.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Lanjut Pilih Lomba & Paket <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection