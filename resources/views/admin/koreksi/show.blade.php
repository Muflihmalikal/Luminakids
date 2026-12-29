@extends('layouts.admin')

@section('title', 'Penilaian Esai Anonim')
@section('page-title', 'Koreksi Sesi ANON-' . str_pad($sesi->id, 4, '0', STR_PAD_LEFT))
@section('page-subtitle', ($sesi->pendaftaran?->kategori?->nama ?? '-') . ' — Kelas ' . ($sesi->pendaftaran?->kategori?->kelas ?? '-'))

@section('page-actions')
    <a href="{{ route('admin.koreksi.index') }}" class="btn btn-outline-secondary btn-sm rounded-3 px-3 bg-white">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
@endsection

@section('content')
    
    <div class="card border rounded-4 shadow-sm mb-4" style="border-color: #DCE3F2;">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="small text-secondary">Kode Peserta (Anonim)</div>
                <div class="h5 fw-bold mb-0" style="color: #14213D;">ANON-{{ str_pad($sesi->id, 4, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div>
                <div class="small text-secondary">Status Penilaian</div>
                @if ($sesi->status === \App\Models\SesiUjian::STATUS_SELESAI)
                    <span class="badge bg-success-subtle text-success-emphasis px-3 py-2 rounded-pill">Selesai</span>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Menunggu Penilaian</span>
                @endif
            </div>
            <div>
                <div class="small text-secondary">Skor Sementara / Akhir</div>
                <div class="h5 fw-bold mb-0" style="color: #14213D;">{{ number_format((float) $sesi->skor_akhir, 2) }} Poin</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column gap-3">
        @forelse ($daftarEsai as $soal)
            @php
                $jawaban = $jawabanEsai->get($soal->id);
                $sudahAdaSkor = $jawaban !== null && $jawaban->skor !== null;
            @endphp
            <section class="card border rounded-4 shadow-sm" style="border-color: #DCE3F2;">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <span class="fw-bold" style="color: #14213D;">Esai #{{ $loop->iteration }}</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-1 rounded-pill">
                                Maks {{ (float) $soal->poin }} Poin
                            </span>
                            @if ($sudahAdaSkor)
                                <span class="badge bg-success-subtle text-success-emphasis px-3 py-1 rounded-pill">
                                    Sudah Dinilai: {{ (float) $jawaban->skor }}
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-1 rounded-pill">
                                    Belum Dinilai
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold text-secondary mb-1">Pertanyaan</div>
                        <div class="p-3 rounded-3 bg-light border rumus">{!! \App\Support\HtmlSoal::bersih($soal->isi) !!}</div>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold text-secondary mb-1">Rubrik Penilaian</div>
                        <div class="p-3 rounded-3 border" style="background: #FFFBEB; border-color: #FDE68A !important;">
                            {{ $soal->rubrik ?: 'Belum ada rubrik penilaian.' }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold text-secondary mb-1">Jawaban Peserta</div>
                        <div class="p-3 rounded-3 border bg-white text-break">
                            @if ($jawaban && trim((string) $jawaban->isi) !== '')
                                {!! nl2br(e($jawaban->isi)) !!}
                            @else
                                <span class="text-secondary fst-italic">Peserta tidak mengisi jawaban.</span>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.koreksi.simpan', [$sesi, $soal]) }}" class="d-flex flex-wrap align-items-end gap-2 pt-2 border-top">
                        @csrf
                        @method('PUT')
                        <div style="width: 180px;">
                            <label for="skor-{{ $soal->id }}" class="form-label small fw-semibold mb-1">Nilai (0 - {{ (float) $soal->poin }})</label>
                            <input
                                type="number"
                                step="0.5"
                                min="0"
                                max="{{ (float) $soal->poin }}"
                                id="skor-{{ $soal->id }}"
                                name="skor"
                                value="{{ old('skor', $sudahAdaSkor ? (float) $jawaban->skor : '') }}"
                                class="form-control rounded-3"
                                required
                            >
                        </div>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Nilai
                        </button>
                    </form>
                </div>
            </section>
        @empty
            <div class="alert alert-info rounded-3 mb-0">Tidak ada soal esai pada kategori ini.</div>
        @endforelse
    </div>

    @include('partials.rumus')
@endsection