@extends('layouts.monitoring')

@section('title', 'Pantauan Ujian')
@section('heading', 'Pantauan Ujian & Audit Log')
@section('subheading', 'Status peserta tiap 10 detik dan catatan pelanggaran')

@section('actions')
    <span class="btn btn-sm btn-outline-success pe-none">● Live • <span id="detik-live">0</span> dtk</span>
@endsection

@section('content')
@php
    $status = request()->query('status', 'semua');
    $tab = ['semua' => 'Semua', 'belum' => 'Belum Mulai', 'aktif' => 'Sedang Mengerjakan', 'selesai' => 'Selesai'];
    $kartu = [
        ['Belum Mulai', $jumlah['belum'].' Peserta', 'Belum membuka ujian', 'clock', 'warning'],
        ['Sedang Mengerjakan', $jumlah['aktif'].' Peserta', 'Aktif di ruang ujian', 'pencil-square', 'primary'],
        ['Selesai Ujian', $jumlah['selesai'].' Peserta', 'Jawaban sudah dikumpulkan', 'check-circle', 'success'],
        ['Peringatan Audit', $jumlahKasus.' Sesi', 'Ada catatan di audit log', 'exclamation-triangle', 'danger'],
    ];
    $nama = $peserta->getCollection()->concat($kasus)->whereNotNull('sesi_id')->pluck('name', 'sesi_id');
    $jam = fn ($waktu) => \Illuminate\Support\Carbon::parse($waktu)->format('H:i:s');
    $judul = fn ($kejadian) => ucfirst(str_replace('_', ' ', $kejadian));
@endphp

<div class="row g-3 mb-4">
    @foreach ($kartu as [$label, $nilai, $info, $ikon, $warna])
        <div class="col-sm-6 col-xl-3">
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

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">Pantauan Ujian Live</h2>
            <small class="text-secondary">
                Sinkron terakhir: <strong>{{ now()->timezone('Asia/Jakarta')->format('H.i.s') }} WIB</strong>
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($tab as $kunci => $teks)
                <a href="{{ route('monitoring.pantauan', ['status' => $kunci]) }}"
                   class="btn btn-sm rounded-pill {{ $status === $kunci ? 'btn-primary' : 'btn-light border' }}">
                    {{ $teks }} <span class="badge text-bg-light">{{ $jumlah[$kunci] }}</span>
                </a>
            @endforeach
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr><th>Peserta &amp; Sekolah</th><th>Kategori</th><th>Progres Soal</th><th>Status</th><th class="text-end">Pelanggaran</th></tr>
                </thead>
                <tbody>
                    @forelse ($peserta as $r)
                        @php
                            [$teks, $warna] = match ($r->status) {
                                'sedang_mengerjakan' => ['Sedang Mengerjakan', 'primary'],
                                'menunggu_penilaian' => ['Menunggu Penilaian', 'info'],
                                'selesai' => ['Selesai', 'success'],
                                default => ['Belum Mulai', 'warning'],
                            };
                        @endphp
                        <tr>
                            <td><strong>{{ $r->name }}</strong><br><small class="text-secondary">{{ $r->sekolah }}</small></td>
                            <td>{{ $r->kategori }}</td>
                            <td style="min-width: 120px;">
                                <small>{{ $r->dijawab }} / {{ $r->jumlah_soal }} Soal</small>
                                <div class="progress" style="height: 5px;">
                                    <div class="progress-bar bg-{{ $warna }}"
                                         style="width: {{ $r->jumlah_soal ? $r->dijawab / $r->jumlah_soal * 100 : 0 }}%"></div>
                                </div>
                            </td>
                            <td><span class="badge rounded-pill bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">{{ $teks }}</span></td>
                            <td class="text-end">
                                @if ($r->pelanggaran)
                                    <button type="button" class="btn btn-sm btn-light border"
                                            data-bs-toggle="modal" data-bs-target="#log-{{ $r->sesi_id }}">
                                        <i class="bi bi-exclamation-triangle"></i> {{ $r->pelanggaran }} Peringatan
                                    </button>
                                @else
                                    <small class="text-secondary">{{ $r->sesi_id ? '0 Pelanggaran' : '-' }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary">Tidak ada peserta pada status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $peserta->links('pagination::bootstrap-5') }}
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
            <h2 class="h6 fw-bold mb-0">Pelanggaran &amp; Audit Log Terbaru</h2>
            <span class="badge bg-warning-subtle text-warning-emphasis">{{ $jumlahKasus }} Kasus Terdeteksi</span>
        </div>
        <div class="row g-3">
            @forelse ($kasus as $c)
                <div class="col-md-6 col-xl-4">
                    <div class="border rounded-3 p-3 h-100 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <strong>{{ $c->name }}</strong><br>
                            <small class="text-danger">
                                {{ $c->total }} Pelanggaran • {{ $judul($logs[$c->sesi_id]->first()->kejadian) }}
                                ({{ $jam($c->terakhir) }})
                            </small>
                        </div>
                        <button type="button" class="btn btn-sm btn-light border text-nowrap"
                                data-bs-toggle="modal" data-bs-target="#log-{{ $c->sesi_id }}">
                            Audit Log
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-secondary">Belum ada pelanggaran.</div>
            @endforelse
        </div>
    </div>
</div>

@foreach ($logs as $sesiId => $daftar)
    <div class="modal fade" id="log-{{ $sesiId }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title h6 fw-bold">Audit Log: {{ $nama[$sesiId] ?? '' }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Waktu</th><th>Kejadian</th><th>Durasi</th><th>Perangkat</th><th>IP</th></tr></thead>
                        <tbody>
                            @foreach ($daftar as $l)
                                <tr>
                                    <td>{{ $jam($l->waktu) }}</td>
                                    <td>{{ $judul($l->kejadian) }}</td>
                                    <td>{{ $l->durasi !== null ? $l->durasi.' dtk' : '-' }}</td>
                                    <td>{{ trim($l->perangkat.' '.$l->browser) ?: '-' }}</td>
                                    <td>{{ $l->ip ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    let detik = 0;
    setInterval(() => {
        detik += 1;
        document.getElementById('detik-live').textContent = detik;
        if (detik >= 10 && !document.querySelector('.modal.show')) location.reload();
    }, 1000);
</script>
@endpush