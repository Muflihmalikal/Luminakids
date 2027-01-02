@if (session('sukses'))
    <div class="alert alert-success border d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="m9 12 2 2 4-4"/>
        </svg>
        <span>{{ session('sukses') }}</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('peringatan') && ! request()->is('admin/soal/import*'))
    <div class="alert alert-warning border d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
        <i class="bi bi-info flex-shrink-0 fs-5" aria-hidden="true"></i>
        <span>{{ session('peringatan') }}</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('error') && ! request()->is('admin/soal/import*'))
    <div class="alert alert-danger border d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="m15 9-6 6M9 9l6 6"/>
        </svg>
        <span>{{ session('error') }}</span>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger border rounded-3 mb-4" role="alert">
        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m15 9-6 6M9 9l6 6"/>
            </svg>
            <span>Periksa kembali isian formulir:</span>
        </div>
        <ul class="mb-0 ps-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif