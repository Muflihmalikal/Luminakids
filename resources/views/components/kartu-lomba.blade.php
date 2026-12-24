@props(['ikon', 'judul', 'kelas', 'biaya'])

<div class="card h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="bg-primary-subtle text-primary rounded p-2 fs-4 lh-1"><i class="bi {{ $ikon }}" aria-hidden="true"></i></span>
            <span class="badge bg-primary-subtle text-primary-emphasis">Kelas {{ $kelas }}</span>
        </div>
        <h3 class="h5">{{ $judul }}</h3>
        <p class="text-secondary">{{ $slot }}</p>
        <p class="fw-bold mt-auto">Rp{{ number_format($biaya, 0, ',', '.') }}</p>
        <a href="{{ url('/register') }}" class="btn btn-masuk w-100">Pilih Bidang Ini</a>
    </div>
</div>