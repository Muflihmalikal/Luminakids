@props([
    'kategori',
    'showLinkGrup' => false,
])

@php
    $biayaAngka = (float) $kategori->biaya;
    $biayaLabel = fmod($biayaAngka, 1.0) == 0.0
        ? 'Rp ' . number_format($biayaAngka, 0, ',', '.')
        : 'Rp ' . number_format($biayaAngka, 2, ',', '.');
    $linkAman = $kategori->link_grup
        && (str_starts_with($kategori->link_grup, 'https://') || str_starts_with($kategori->link_grup, 'http://'));
@endphp

<div {{ $attributes->merge(['class' => 'card h-100 ' . ($kategori->is_aktif ? '' : 'opacity-75')]) }}>
    <div class="card-body d-flex flex-column gap-3">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <div>
                <h3 class="h5 mb-1">{{ $kategori->nama }}</h3>
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                    <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>
                    Kelas {{ $kategori->kelas }}
                </span>
            </div>
            <x-chip-status :status="$kategori->is_aktif ? 'aktif' : 'nonaktif'" />
        </div>

        <div class="d-flex flex-column gap-2 small">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-cash-stack text-secondary" aria-hidden="true"></i>
                <span class="fw-bold" style="color: var(--lk-navy);">{{ $biayaLabel }}</span>
            </div>
            <div class="d-flex align-items-center gap-2 text-secondary">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>{{ $kategori->durasi }} menit</span>
                @if (! is_null($kategori->jumlah_soal))
                    <span>&bull;</span>
                    <i class="bi bi-list-ol" aria-hidden="true"></i>
                    <span>{{ $kategori->jumlah_soal }} soal</span>
                @endif
            </div>
            <div class="d-flex align-items-start gap-2 text-secondary">
                <i class="bi bi-calendar-event mt-1" aria-hidden="true"></i>
                <span>
                    {{ $kategori->mulai?->format('d M Y, H:i') ?? '[TANGGAL]' }}
                    &ndash;
                    {{ $kategori->selesai?->format('d M Y, H:i') ?? '[TANGGAL]' }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 text-secondary">
                @if ($showLinkGrup && $linkAman)
                    <i class="bi bi-whatsapp text-success" aria-hidden="true"></i>
                    <a href="{{ $kategori->link_grup }}" target="_blank" rel="noopener noreferrer" class="fw-bold text-decoration-none">
                        Buka Grup WA
                        <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                    </a>
                @elseif ($linkAman)
                    <i class="bi bi-link-45deg" aria-hidden="true"></i>
                    <span>Tautan grup WA siap (terbuka setelah Lunas)</span>
                @else
                    <i class="bi bi-file-earmark-lock" aria-hidden="true"></i>
                    <span>Tautan grup WA belum diisi</span>
                @endif
            </div>
        </div>

        @if ($kategori->relationLoaded('paket') && $kategori->paket->isNotEmpty())
            <div class="d-flex flex-wrap gap-1">
                @foreach ($kategori->paket as $paket)
                    <span class="badge bg-accent-soft">{{ $paket->nama }}</span>
                @endforeach
            </div>
        @endif

        @if ($slot->isNotEmpty())
            <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2">
                {{ $slot }}
            </div>
        @endif
    </div>
</div>