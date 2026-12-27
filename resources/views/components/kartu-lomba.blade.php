@props([
    'ikon',
    'judul',
    'kelas',
    'biaya',
    'jadwal' => null,
    'durasi' => null,
    'jumlahSoal' => null,
    'labelTombol' => 'Pilih Kategori Ini',
    'href' => null,
    'kategoriId' => null,
])

<div class="card h-100 rounded-4 border shadow-sm" style="border-color: #DCE3F2;">
    <div class="card-body d-flex flex-column p-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="bg-primary-subtle text-primary rounded-3 p-2 fs-4 lh-1">
                <i class="bi {{ $ikon }}" aria-hidden="true"></i>
            </span>
            <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2">Kelas {{ $kelas }}</span>
        </div>

        <h3 class="h5 fw-bold mb-2" style="color: #14213D;">{{ $judul }}</h3>
        <p class="text-secondary small">{{ $slot }}</p>

        @if ($jadwal || $durasi || ! is_null($jumlahSoal))
            <ul class="list-unstyled small text-secondary mb-3">
                @if ($jadwal)
                    <li class="mb-1">
                        <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                        <strong>Jadwal:</strong> {{ $jadwal }}
                    </li>
                @endif
                @if ($durasi)
                    <li class="mb-1">
                        <i class="bi bi-clock me-1" aria-hidden="true"></i>
                        <strong>Durasi:</strong> {{ $durasi }} menit
                    </li>
                @endif
                @if (! is_null($jumlahSoal))
                    <li>
                        <i class="bi bi-list-check me-1" aria-hidden="true"></i>
                        <strong>Jumlah Soal:</strong> {{ $jumlahSoal }} soal
                    </li>
                @endif
            </ul>
        @endif

        <p class="fw-bold fs-5 mt-auto mb-3" style="color: #14213D;">
            Rp{{ number_format((float) $biaya, 0, ',', '.') }}
        </p>

        @if ($href)
            <a
                href="{{ $href }}"
                class="btn btn-masuk w-100 d-inline-flex align-items-center justify-content-center fw-semibold"
                style="min-height: 44px;"
            >
                {{ $labelTombol }}
            </a>
        @elseif (auth()->check())
            <form method="POST" action="{{ route('pendaftaran.mulai') }}" class="w-100">
                @csrf
                @if (! is_null($kategoriId))
                    <input type="hidden" name="kategori" value="{{ $kategoriId }}">
                @endif
                <button
                    type="submit"
                    class="btn btn-masuk w-100 d-inline-flex align-items-center justify-content-center fw-semibold"
                    style="min-height: 44px;"
                >
                    {{ $labelTombol }}
                </button>
            </form>
        @else
            <a
                href="{{ url('/register') }}"
                class="btn btn-masuk w-100 d-inline-flex align-items-center justify-content-center fw-semibold"
                style="min-height: 44px;"
            >
                {{ $labelTombol }}
            </a>
        @endif
    </div>
</div>