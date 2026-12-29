@extends('layouts.monitoring')

@section('title', 'Rekap Nilai')
@section('heading', 'Rekap Nilai & Peringkat')
@section('subheading', 'Hasil akhir dan peringkat peserta')

@section('actions')
    @foreach (['excel' => ['Excel', 'btn-light border'], 'pdf' => ['PDF', 'btn-primary']] as $format => [$teks, $kelas])
        <a href="{{ route('monitoring.ekspor', array_filter(['format' => $format, 'kategori' => $kategoriId, 'cari' => $cari])) }}"
           class="btn btn-sm {{ $kelas }}">{{ $teks }}</a>
    @endforeach
@endsection

@section('content')
@php
    $angka = fn ($n) => number_format($n, 1, ',', '.');
    $totalDikumpulkan = $jumlahSelesai + $menunggu;

    $kartu = [
        ['Skor Tertinggi', $tertinggi ? $angka($tertinggi->nilai).' Poin' : '-',
            $tertinggi ? $tertinggi->name.' • '.$tertinggi->kategori : 'Belum ada nilai', 'trophy', 'warning'],
        ['Rata-rata Skor', $jumlahSelesai ? $angka($rataRata).' Poin' : '-',
            'Dari '.$jumlahSelesai.' hasil final', 'bar-chart', 'primary'],
        ['Status Koreksi', $totalDikumpulkan ? floor($jumlahSelesai / $totalDikumpulkan * 100).'% Terhitung' : '-',
            $menunggu.' menunggu penilaian', 'check-circle', 'success'],
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach ($kartu as [$label, $nilai, $info, $ikon, $warna])
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between small text-secondary">
                        <span>{{ $label }}</span>
                        <i class="bi bi-{{ $ikon }} text-{{ $warna }} fs-5" aria-hidden="true"></i>
                    </div>
                    <div class="h4 fw-bold my-2" style="color: var(--lk-navy);">{{ $nilai }}</div>
                    <div class="small text-secondary">{{ $info }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('monitoring.rekap', array_filter(['cari' => $cari])) }}"
                   class="btn btn-sm rounded-pill {{ $kategoriId ? 'btn-light border' : 'btn-primary' }}">
                    Semua Kategori
                </a>
                @foreach ($daftarKategori as $id => $nama)
                    <a href="{{ route('monitoring.rekap', array_filter(['kategori' => $id, 'cari' => $cari])) }}"
                       class="btn btn-sm rounded-pill {{ $kategoriId === $id ? 'btn-primary' : 'btn-light border' }}">
                        {{ $nama }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('monitoring.rekap') }}" class="input-group input-group-sm w-auto">
                @if ($kategoriId)
                    <input type="hidden" name="kategori" value="{{ $kategoriId }}">
                @endif
                <input type="search" name="cari" value="{{ $cari }}" class="form-control"
                       placeholder="Cari nama atau sekolah..." aria-label="Cari nama atau sekolah">
                <button class="btn btn-outline-primary" aria-label="Cari"><i class="bi bi-search"></i></button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Peringkat</th><th>Peserta &amp; Sekolah</th><th>Kategori Lomba</th>
                        <th>Waktu Selesai</th><th>Keterangan</th><th class="text-end">Skor Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peserta as $r)
                        @php $warna = [1 => 'warning', 2 => 'primary', 3 => 'success'][$r->peringkat] ?? 'secondary'; @endphp
                        <tr>
                            <td><span class="badge bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">#{{ $r->peringkat }}</span></td>
                            <td><strong>{{ $r->name }}</strong><br><small class="text-secondary">{{ $r->sekolah }}</small></td>
                            <td>{{ $r->kategori }}</td>
                            <td>{{ $r->selesai ? intdiv($r->detik, 60).' mnt '.($r->detik % 60).' dtk' : '-' }}</td>
                            <td><span class="badge bg-success-subtle text-success-emphasis">Final</span></td>
                            <td class="text-end fw-bold">{{ $angka($r->nilai) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $peserta->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection