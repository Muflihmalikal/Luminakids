@extends('layouts.monitoring')

@section('title', 'Monitoring Stakeholder')
@section('heading', 'Monitoring Stakeholder')
@section('subheading', 'Pantau pendaftar, ujian live, audit log & rekap nilai')

@section('actions')
    <span class="btn btn-sm btn-outline-success pe-none">● Live • <span id="detik-live">0</span> dtk</span>
    @foreach (['excel' => ['Excel', 'btn-light border'], 'pdf' => ['PDF', 'btn-primary']] as $format => [$teks, $kelas])
        @if (Route::has('monitoring.ekspor'))
            <a href="{{ route('monitoring.ekspor', ['format' => $format]) }}" class="btn btn-sm {{ $kelas }}">
                <i class="bi bi-file-earmark-{{ $format }}"></i> {{ $teks }}
            </a>
        @else
            <button type="button" class="btn btn-sm {{ $kelas }}" disabled>
                <i class="bi bi-file-earmark-{{ $format }}"></i> {{ $teks }}
            </button>
        @endif
    @endforeach
@endsection

@section('content')
@php
    $angka = fn ($n, $desimal = 0) => number_format($n, $desimal, ',', '.');
    $persen = fn ($bagian, $total) => $total ? $bagian / $total * 100 : 0;

    $totalDaftar = collect($kategori)->sum('daftar');
    $totalLunas = collect($kategori)->sum('lunas');
    $totalBayar = collect($kategori)->sum('total');

    // [label, nilai, keterangan, ikon, warna]
    $kartu = [
        ['Total Pendaftar', $angka($totalDaftar).' Pendaftaran', $angka($jumlahSekolah).' SD • '.count($kategori).' Kategori Lomba', 'people', 'primary'],
        ['Peserta Lunas', $angka($totalLunas).' Pendaftaran', $angka($persen($totalLunas, $totalDaftar), 1).'% Terverifikasi Lunas', 'patch-check', 'success'],
        ['Total Pembayaran', 'Rp '.$angka($totalBayar / 1000000, 1).' Jt', 'Dari '.$angka($totalLunas).' pendaftaran lunas', 'wallet2', 'warning'],
        ['Status Ujian Aktif', $angka($ujian['aktif']).' Aktif', $angka($ujian['belum']).' Belum • '.$angka($ujian['selesai']).' Selesai', 'stopwatch', 'primary'],
    ];

    $statusUjian = [
        'belum' => ['Belum Mulai', 'warning'],
        'aktif' => ['Aktif Ujian', 'primary'],
        'selesai' => ['Selesai', 'success'],
    ];
    $warnaRank = ['warning', 'primary', 'success'];
@endphp

<div class="row g-3 mb-4">
    @foreach ($kartu as [$label, $nilai, $info, $ikon, $warna])
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center small text-secondary">
                        <span>{{ $label }}</span>
                        <span class="badge rounded-circle p-2 bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">
                            <i class="bi bi-{{ $ikon }} fs-6" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="h4 fw-bold my-2" style="color: var(--lk-navy);">{{ $nilai }}</div>
                    <div class="small text-secondary">{{ $info }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Ringkasan Pendaftar &amp; Pembayaran per Kategori</h2>
                <small class="text-secondary">Jumlah pendaftar, peserta lunas, dan pembayaran masuk per bidang lomba.</small>
            </div>
            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis align-self-start">
                Diperbarui otomatis setiap 10 detik
            </span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Kategori Lomba</th><th>Jumlah Pendaftar</th><th>Peserta Lunas</th><th>Menunggu Bayar</th><th class="text-end">Total Pembayaran</th></tr>
                </thead>
                <tbody>
                    @forelse ($kategori as $k)
                        <tr>
                            <td><strong>{{ $k['nama'] }}</strong><br><small class="text-secondary">{{ $k['info'] }}</small></td>
                            <td class="fw-bold">{{ $angka($k['daftar']) }} Peserta</td>
                            <td>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">
                                    {{ $angka($k['lunas']) }} Lunas ({{ $angka($persen($k['lunas'], $k['daftar']), 1) }}%)
                                </span>
                            </td>
                            <td>{{ $angka($k['daftar'] - $k['lunas']) }} Peserta</td>
                            <td class="text-end fw-bold text-nowrap">Rp {{ $angka($k['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary">Belum ada kategori lomba.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>Total Keseluruhan</td>
                        <td>{{ $angka($totalDaftar) }} Pendaftaran</td>
                        <td class="text-success">{{ $angka($totalLunas) }} Lunas</td>
                        <td class="text-warning-emphasis">{{ $angka($totalDaftar - $totalLunas) }} Menunggu</td>
                        <td class="text-end text-nowrap">Rp {{ $angka($totalBayar) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Ujian Aktif</h2>
                        <small class="text-secondary">Status pengerjaan peserta saat ini</small>
                    </div>
                    @if (Route::has('monitoring.pantauan'))
                        <a href="{{ route('monitoring.pantauan') }}" class="btn btn-sm btn-light border">Pantauan Live</a>
                    @endif
                </div>

                <div class="row g-2 text-center mb-3">
                    @foreach ($statusUjian as $kunci => [$teks, $warna])
                        <div class="col-4">
                            <div class="p-2 rounded-3 border border-{{ $warna }}-subtle bg-{{ $warna }}-subtle">
                                <div class="fw-bold">{{ $angka($ujian[$kunci]) }}</div>
                                <small>{{ $teks }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Peserta</th><th>Progres</th><th class="text-end">Status</th></tr></thead>
                        <tbody>
                            @forelse ($peserta as $p)
                                <tr>
                                    <td><strong>{{ $p['nama'] }}</strong><br><small class="text-secondary">{{ $p['info'] }}</small></td>
                                    <td style="min-width: 90px;">
                                        <small>{{ $p['dijawab'] }}/{{ $p['soal'] }}</small>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar {{ $p['selesai'] ? 'bg-success' : '' }}"
                                                 style="width: {{ $persen($p['dijawab'], $p['soal']) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        @if ($p['peringatan'] > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                                <i class="bi bi-exclamation-triangle"></i> {{ $p['peringatan'] }} Peringatan
                                            </span>
                                        @elseif ($p['selesai'])
                                            <span class="badge bg-success-subtle text-success-emphasis">Selesai</span>
                                        @else
                                            <span class="badge bg-primary-subtle text-primary-emphasis">Aktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-secondary">Belum ada peserta yang mengerjakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Rekap Nilai &amp; Peringkat</h2>
                        <small class="text-secondary">Peringkat sementara &amp; rata-rata skor nasional</small>
                    </div>
                    @if (Route::has('monitoring.rekap'))
                        <a href="{{ route('monitoring.rekap') }}" class="btn btn-sm btn-light border">Semua Nilai</a>
                    @endif
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 rounded-3 border border-warning-subtle bg-warning-subtle d-flex justify-content-between">
                            <small>Skor Tertinggi</small><strong>{{ $peringkat ? $angka($skorTertinggi, 1) : '-' }}</strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3 border bg-light d-flex justify-content-between">
                            <small>Rata-rata</small><strong>{{ $peringkat ? $angka($rataRata, 1) : '-' }}</strong>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Rank</th><th>Peserta</th><th>Waktu</th><th class="text-end">Skor</th></tr></thead>
                        <tbody>
                            @forelse ($peringkat as $r)
                                <tr>
                                    <td>
                                        <span class="badge bg-{{ $warnaRank[$loop->index] ?? 'secondary' }}-subtle text-{{ $warnaRank[$loop->index] ?? 'secondary' }}-emphasis">
                                            #{{ $loop->iteration }}
                                        </span>
                                    </td>
                                    <td><strong>{{ $r['nama'] }}</strong><br><small class="text-secondary">{{ $r['info'] }}</small></td>
                                    <td><small>{{ $r['waktu'] }}</small></td>
                                    <td class="text-end fw-bold">{{ $angka($r['nilai'], 1) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary">Belum ada nilai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let detik = 0;
    setInterval(() => {
        detik += 1;
        document.getElementById('detik-live').textContent = detik;
        if (detik === 10) location.reload();
    }, 1000);
</script>
@endpush