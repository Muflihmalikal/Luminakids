@props([
    'ikon',
    'judul',
    'kelas',
    'biaya',
    'jadwal' => null,
    'durasi' => null,
    'jumlahSoal' => null,
])

<div class="card h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="bg-primary-subtle text-primary rounded p-2 fs-4 lh-1"><i class="bi {{ $ikon }}" aria-hidden="true"></i></span>
            <span class="badge bg-primary-subtle text-primary-emphasis">Kelas {{ $kelas }}</span>
        </div>
        <h3 class="h5">{{ $judul }}</h3>
        <p class="text-secondary">{{ $slot }}</p>

        @if ($jadwal || $durasi || ! is_null($jumlahSoal))
            <ul class="list-unstyled small text-secondary mb-3">
                @if ($jadwal)
                    <li class="mb-1"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i><strong>Jadwal:</strong> {{ $jadwal }}</li>
                @endif
                @if ($durasi)
                    <li class="mb-1"><i class="bi bi-clock me-1" aria-hidden="true"></i><strong>Durasi:</strong> {{ $durasi }} menit</li>
                @endif
                @if (! is_null($jumlahSoal))
                    <li><i class="bi bi-list-check me-1" aria-hidden="true"></i><strong>Jumlah Soal:</strong> {{ $jumlahSoal }} soal</li>
                @endif
            </ul>
        @endif

        <p class="fw-bold mt-auto">Rp{{ number_format((float) $biaya, 0, ',', '.') }}</p>
        <a href="{{ url('/register') }}" class="btn btn-masuk w-100">Pilih Bidang Ini</a>
    </div>
</div>