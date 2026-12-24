@extends('layouts.app')

@section('title', 'Daftar Kategori Lomba - Lumina Kids')

@section('content')
<section class="py-4 py-md-5">
    <h1 class="h2 mb-1">Daftar Kategori Lomba</h1>

    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-4">
        <p class="text-secondary mb-0">Lihat kelas, biaya, jadwal, durasi, dan jumlah soal sebelum mendaftar.</p>
        <a href="{{ url('/') }}" class="lk-back-link d-inline-flex align-items-center gap-1 text-nowrap">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    @if ($kategori->isEmpty())
        <div class="alert alert-info mb-0">Belum ada kategori lomba yang aktif saat ini.</div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach ($kategori as $item)
                @php
                    [$ikon, $deskripsi] = match (true) {
                        str_contains($item->nama, 'Matematika') => ['bi-calculator', 'Mengasah berhitung cepat, pola bilangan, dan pemecahan masalah cerita sehari-hari.'],
                        str_contains($item->nama, 'Sains') => ['bi-eyedropper', 'Pertanyaan seputar alam sekitar, makhluk hidup, energi, dan pengamatan sederhana.'],
                        str_contains($item->nama, 'Bahasa') => ['bi-book', 'Memahami bacaan pendek, kosakata baku, dan menyusun kalimat yang runtut.'],
                        default => ['bi-trophy', 'Uji kemampuanmu di bidang ini.'],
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
                    >
                        {{ $deskripsi }}
                    </x-kartu-lomba>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection