@extends('layouts.admin')

@section('title', 'Koreksi Esai')
@section('page-title', 'Koreksi Esai (Anonim)')
@section('page-subtitle', 'Nilai jawaban esai berdasarkan rubrik tanpa menampilkan identitas peserta')

@section('content')
    <style>
        .kr-card { border: 1px solid #E5E7EB; border-radius: 16px; background: #fff; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .kr-pill { border: 1px solid #E2E8F0; background: #fff; color: #334155; font-size: .825rem; font-weight: 600; padding: 6px 14px; border-radius: 999px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .kr-pill.active { background: #142B6F; border-color: #142B6F; color: #fff; }
        .kr-status { font-size: .75rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; display: inline-flex; align-items: center; gap: 5px; }
        .kr-status.menunggu { background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
        .kr-status.selesai { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
    </style>

    <div class="kr-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.koreksi.index', ['status' => 'menunggu_penilaian']) }}"
                   class="kr-pill {{ $statusFilter === 'menunggu_penilaian' ? 'active' : '' }}">
                    Menunggu Penilaian ({{ $jumlahMenunggu }})
                </a>
                <a href="{{ route('admin.koreksi.index', ['status' => 'selesai']) }}"
                   class="kr-pill {{ $statusFilter === 'selesai' ? 'active' : '' }}">
                    Sudah Dinilai
                </a>
                <a href="{{ route('admin.koreksi.index', ['status' => 'semua']) }}"
                   class="kr-pill {{ $statusFilter === 'semua' ? 'active' : '' }}">
                    Semua
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Sesi (Anonim)</th>
                        <th>Kategori</th>
                        <th>Progres Esai</th>
                        <th>Status</th>
                        <th>Waktu Selesai</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarSesi as $sesi)
                        <tr>
                            <td class="ps-4 fw-bold" style="color: #14213D;">
                                ANON-{{ str_pad($sesi->id, 4, '0', STR_PAD_LEFT) }}
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: #14213D;">{{ $sesi->pendaftaran?->kategori?->nama ?? '-' }}</div>
                                <div class="small text-secondary">Kelas {{ $sesi->pendaftaran?->kategori?->kelas ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $sesi->esai_dinilai }} / {{ $sesi->total_esai }}</span>
                                <span class="small text-secondary">dinilai</span>
                            </td>
                            <td>
                                @if ($sesi->status === \App\Models\SesiUjian::STATUS_SELESAI)
                                    <span class="kr-status selesai"><i class="bi bi-check-circle"></i> Selesai</span>
                                @else
                                    <span class="kr-status menunggu"><i class="bi bi-clock-history"></i> Menunggu Penilaian</span>
                                @endif
                            </td>
                            <td class="small text-secondary">
                                {{ $sesi->selesai?->format('d M Y H:i') ?? '-' }}
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.koreksi.show', $sesi) }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                                    <i class="bi bi-pencil-square me-1"></i>
                                    {{ $sesi->status === \App\Models\SesiUjian::STATUS_SELESAI ? 'Lihat / Ubah' : 'Nilai Esai' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">
                                Tidak ada sesi ujian yang perlu dikoreksi pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection