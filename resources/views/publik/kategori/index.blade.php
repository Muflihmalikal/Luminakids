@extends('layouts.app')

@section('title', 'Daftar Kategori Lomba - Lumina Kids')

@section('content')
<section class="py-4 py-md-5 mx-auto" style="max-width: 1140px;">
    <div class="card border rounded-4 shadow-sm overflow-hidden" style="border-color: #DCE3F2;">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h1 class="h2 fw-bold mb-1" style="color: #14213D;">Daftar Kategori Lomba</h1>
                    <p class="mb-0" style="color: #55607A;">Lihat kelas, biaya, jadwal, durasi, dan jumlah soal sebelum mendaftar.</p>
                </div>
                <a
                    href="{{ url('/') }}"
                    class="lk-back-link d-inline-flex align-items-center gap-2 px-3 py-2 text-nowrap"
                    style="min-height: 44px;"
                >
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            @if ($kategori->isEmpty())
                <div class="alert alert-info rounded-3 mb-0">Belum ada kategori lomba yang aktif saat ini.</div>
            @else
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    @foreach ($kategori as $item)
                        @php
                            [$ikon, $deskripsi] = match (true) {
                                str_contains($item->nama, 'Matematika') => ['bi-calculator', 'Mengasah berhitung cepat, pola bilangan, dan pemecahan masalah cerita sehari-hari.'],
                                str_contains($item->nama, 'Sains') => ['bi-eyedropper', 'Pertanyaan seputar alam sekitar, makhluk hidup, energi, dan pengamatan sederhana.'],
                                str_contains($item->nama, 'Bahasa') => ['bi-book', 'Memahami bacaan pendek, kosakata baku, dan menyusun kalimat yang runtut.'],
                                default => ['bi-trophy', 'Uji kemampuanmu di kategori ini.'],
                            };

                            $jadwal = match (true) {
                                $item->mulai && $item->selesai => $item->mulai->translatedFormat('d M Y H:i') . ' – ' . $item->selesai->format('H:i') . ' WIB',
                                (bool) $item->mulai => $item->mulai->translatedFormat('d M Y H:i') . ' WIB',
                                default => null,
                            };

                            $jumlahSoal = $item->jumlah_soal ?: $item->soal_count;
                        @endphp
                        <div class="col">
                            <x-kartu-lomba
                                :ikon="$ikon"
                                :judul="$item->nama"
                                :kelas="$item->kelas"
                                :biaya="$item->biaya"
                                :jadwal="$jadwal"
                                :durasi="$item->durasi"
                                :jumlah-soal="$jumlahSoal"
                                label-tombol="Pilih Kategori Ini"
                            >
                                {{ $deskripsi }}
                            </x-kartu-lomba>
                        </div>
                    @endforeach
                </div>
            @endif

            @php
                $paketKatalog = [
                    [
                        'kode' => 'mandiri',
                        'nama' => 'Paket Mandiri',
                        'subjudul' => 'Untuk 1 kategori lomba pilihan.',
                        'harga' => 'Rp 50.000',
                        'unggulan' => false,
                        'btn' => 'btn-outline-secondary',
                        'fitur' => ['Akses ujian online 1 kategori', 'Laporan skor PDF resmi', 'E-Sertifikat peserta'],
                    ],
                    [
                        'kode' => 'juara',
                        'nama' => 'Paket Juara (2 Kategori)',
                        'subjudul' => 'Kombinasi 2 kategori lomba bebas.',
                        'harga' => 'Rp 85.000',
                        'badge' => 'Paling Populer • Hemat Rp 15.000',
                        'unggulan' => true,
                        'btn' => 'btn-primary',
                        'fitur' => ['Akses ujian 2 kategori lomba', 'Simulasi latihan soal', 'Laporan skor PDF & E-Sertifikat'],
                    ],
                    [
                        'kode' => 'lengkap',
                        'nama' => 'Paket Lengkap (3 Kategori)',
                        'subjudul' => 'Ikuti semua kategori dengan bimbingan tryout.',
                        'harga' => 'Rp 120.000',
                        'unggulan' => false,
                        'btn' => 'btn-warning',
                        'fitur' => ['Semua 3 kategori lomba', 'Pembahasan soal & tryout', 'Laporan skor PDF & E-Sertifikat'],
                    ],
                ];
            @endphp

            <div class="mt-5 pt-4 border-top">
                <h2 class="h4 fw-bold mb-1" style="color: #14213D;">Pilih Paket Pendaftaran</h2>
                <p class="mb-4" style="color: #55607A;">Bandingkan paket belajar sebelum melanjutkan pendaftaran.</p>

                <div class="row g-4">
                    @foreach ($paketKatalog as $paket)
                        <div class="col-12 col-md-4">
                            <div class="card h-100 rounded-4 p-4 {{ $paket['unggulan'] ? 'border-primary border-2 shadow-sm' : 'border' }}" style="border-color: #DCE3F2;">
                                @if (!empty($paket['badge']))
                                    <span
                                        class="badge align-self-start mb-2 px-3 py-2 fw-semibold"
                                        style="background-color: #FFF1C2; color: #6B4E00;"
                                    >
                                        {{ $paket['badge'] }}
                                    </span>
                                @endif

                                <h3 class="h5 fw-bold mb-1" style="color: #14213D;">{{ $paket['nama'] }}</h3>
                                <p class="small mb-3" style="color: #55607A;">{{ $paket['subjudul'] }}</p>

                                <div class="h4 fw-bold mb-3" style="color: #14213D;">{{ $paket['harga'] }}</div>

                                <ul class="list-unstyled small mb-4 flex-grow-1" style="color: #55607A;">
                                    @foreach ($paket['fitur'] as $fitur)
                                        <li class="mb-2 d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill flex-shrink-0" style="color: #17794F;" aria-hidden="true"></i>
                                            <span>{{ $fitur }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <a
                                    href="{{ auth()->check() ? route('pendaftaran.paket', ['paket' => $paket['kode']]) : route('register') }}"
                                    class="btn w-100 fw-semibold d-inline-flex align-items-center justify-content-center {{ $paket['btn'] }}"
                                    style="min-height: 44px;"
                                >
                                    Pilih {{ explode(' (', $paket['nama'])[0] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
