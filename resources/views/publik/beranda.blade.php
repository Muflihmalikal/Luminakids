@extends('layouts.app')

@section('title', 'Lumina Kids')

@section('content')
<section class="row align-items-center g-4 py-4">
    <div class="col-lg-6">
        <span class="badge text-bg-accent mb-3"><i class="bi bi-trophy"></i> Kompetisi Akademik SD Kelas 1–6</span>
        <h1 class="display-lk">Belajar Seru, Ujian Nyaman,<br>Raih Prestasi Nasional</h1>
        <p class="fs-5 text-secondary my-3">Lumina Kids menghadirkan ujian lomba Matematika, Sains, dan Literasi untuk siswa SD dengan soal ramah anak, tanpa tekanan layar penuh, dan laporan skor PDF resmi.</p>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ url('/register') }}" class="btn btn-primary"><i class="bi bi-rocket-takeoff"></i> Daftar Sekarang</a>
            <a href="{{ route('kategori.index') }}" class="btn btn-masuk"><i class="bi bi-box-seam"></i> Lihat Paket Lomba</a>
        </div>
        <span class="badge bg-primary-subtle text-primary-emphasis me-2"><i class="bi bi-calendar-event"></i> Pelaksanaan: [TANGGAL]</span>
        <span class="badge bg-primary-subtle text-primary-emphasis"><i class="bi bi-tag"></i> Mulai {{ $kategori->isEmpty() ? '-' : 'Rp' . number_format($kategori->min('biaya'), 0, ',', '.') }}</span>
    </div>
    <div class="col-lg-6">
        <div class="card p-2">
            <img src="{{ asset('images/hero.png') }}" class="img-fluid rounded" alt="Dua siswa SD belajar bersama">
        </div>
    </div>
</section>

<section id="bidang-lomba" class="py-5">
    <h2>Bidang Lomba Utama</h2>
    <p class="text-secondary">Pilih bidang lomba sesuai jenjang kelas.</p>
    <div class="row g-4">
        @forelse ($kategori as $item)
            @php
                // Tabel kategori belum punya kolom ikon dan deskripsi, jadi ditebak dari nama
                [$ikon, $deskripsi] = match (true) {
                    str_contains($item->nama, 'Matematika') => ['bi-calculator', 'Mengasah berhitung cepat, pola bilangan, dan pemecahan masalah cerita sehari-hari.'],
                    str_contains($item->nama, 'Sains') => ['bi-eyedropper', 'Pertanyaan seputar alam sekitar, makhluk hidup, energi, dan pengamatan sederhana.'],
                    str_contains($item->nama, 'Bahasa') => ['bi-book', 'Memahami bacaan pendek, kosakata baku, dan menyusun kalimat yang runtut.'],
                    default => ['bi-trophy', 'Uji kemampuanmu di bidang ini.'],
                };
            @endphp
            <div class="col-md-4">
                <x-kartu-lomba :ikon="$ikon" :judul="$item->nama" :kelas="$item->kelas" :biaya="$item->biaya">{{ $deskripsi }}</x-kartu-lomba>
            </div>
        @empty
            <div class="col-12">
                <p class="text-secondary">Bidang lomba belum dibuka.</p>
            </div>
        @endforelse
    </div>
</section>

<section id="alur-pendaftaran" class="card my-4">
    <div class="card-body row align-items-center g-4 p-4">
        <div class="col-lg-4">
            <h2 class="h3">Alur Mudah untuk Orang Tua & Siswa</h2>
            <p class="text-secondary mb-0">Token, jadwal ujian, dan tautan grup WhatsApp resmi akan terbuka otomatis setelah pembayaran berstatus Lunas.</p>
        </div>
        <div class="col-lg-8">
            <div class="row g-3">
                @foreach ([
                    ['bi-person-plus', '1. Daftar Akun', 'Orang tua mengisi profil siswa dan memilih kelas 1–6.'],
                    ['bi-credit-card', '2. Pilih Paket & Bayar', 'Pilih lomba tunggal atau paket hemat, lalu selesaikan pembayaran.'],
                    ['bi-key', '3. Terima Token & Jadwal', 'Setelah lunas, akses token ujian dan grup WhatsApp di dashboard.'],
                    ['bi-file-earmark-pdf', '4. Ujian & Unduh Skor PDF', 'Kerjakan 3 tipe soal dengan nyaman dan dapatkan laporan hasil A4.'],
                ] as [$ikon, $judul, $isi])
                    <div class="col-md-6">
                        <div class="bg-primary-subtle border rounded p-3 h-100">
                            <h3 class="h6"><i class="bi {{ $ikon }}"></i> {{ $judul }}</h3>
                            <p class="text-secondary mb-0">{{ $isi }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section id="jadwal" class="card">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5">Siap Mengikuti Lumina Kids [TANGGAL]?</h2>
            <p class="text-secondary mb-0">Pendaftaran dibuka hingga [TANGGAL] dengan promo [DISKON] untuk paket 2 bidang lomba.</p>
        </div>
        <a href="{{ url('/register') }}" class="btn btn-primary">Mulai Pendaftaran</a>
    </div>
</section>
@endsection