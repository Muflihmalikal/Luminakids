@extends('layouts.admin')

@section('title', 'Import Soal XLSX')
@section('page-title', 'Import Soal XLSX')
@section('page-subtitle', 'Unggah file Excel (.xlsx) untuk menambahkan soal pilihan ganda dan esai beserta opsi atau rubrik')

@section('page-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.soal.import.template') }}" class="btn btn-outline-secondary btn-sm rounded-3 px-3 bg-white">
            <i class="bi bi-download me-1"></i> Unduh Template
        </a>
        <a href="{{ route('admin.soal.index') }}" class="btn btn-primary btn-sm rounded-3 px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Bank Soal
        </a>
    </div>
@endsection

@section('content')
    <style>
        .imp-card { border: 1px solid #E5E7EB; border-radius: 16px; background: #fff; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .imp-dropzone { border: 1.5px dashed #CBD5E1; border-radius: 14px; background: #F8FAFC; padding: 24px; transition: .15s; }
        .imp-dropzone:hover { border-color: #2563EB; background: #F4F7FC; }
        .imp-code { background: #F1F5F9; color: #0F172A; padding: 2px 6px; border-radius: 6px; font-size: .8rem; }
    </style>

    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 shadow-sm mb-4">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i> Periksa kembali input berikut:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="imp-card p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <h2 class="h6 fw-bold mb-1" style="color:#14213D;">Unggah Berkas XLSX</h2>
                        <p class="small text-secondary mb-0">Gunakan sheet <span class="imp-code">Soal</span> sesuai <span class="imp-code">contoh-soal.xlsx</span>.</p>
                    </div>
                    <a href="{{ route('admin.soal.import.template') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Template XLSX
                    </a>
                </div>

                <form method="POST" action="{{ route('admin.soal.import.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="imp-dropzone mb-4">
                        <label for="file" class="form-label fw-semibold mb-2" style="color:#14213D;">
                            Pilih File XLSX
                        </label>
                        <input
                            type="file"
                            id="file"
                            name="file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            class="form-control rounded-3 @error('file') is-invalid @enderror"
                            required
                        >
                        <div class="form-text mt-2">
                            Format yang didukung: <span class="imp-code">.xlsx</span>.
                        </div>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary rounded-3 px-4">
                            <i class="bi bi-upload me-1"></i> Import Soal
                        </button>
                        <a href="{{ route('admin.soal.index') }}" class="btn btn-outline-secondary rounded-3 px-4 bg-white">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="imp-card p-4 h-100">
                <h2 class="h6 fw-bold mb-2" style="color:#14213D;">Panduan Kolom Template</h2>
                <p class="small text-secondary mb-3">
                    Urutan header wajib (10 kolom):
                </p>
                <div class="small mb-3 p-3 rounded-3 bg-light border text-break">
                    <code>tipe,pertanyaan,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,kunci,poin,rubrik</code>
                </div>
                <ul class="small text-secondary mb-0 ps-3">
                    <li class="mb-1"><strong class="text-dark">pg:</strong> isi <span class="imp-code">opsi_a</span>–<span class="imp-code">opsi_e</span> (opsional) dan <span class="imp-code">kunci</span> (<span class="imp-code">A</span>–<span class="imp-code">E</span>).</li>
                    <li class="mb-1"><strong class="text-dark">pg_kompleks:</strong> pisahkan kunci dengan koma tanpa spasi (mis. <span class="imp-code">A,C</span>).</li>
                    <li class="mb-1"><strong class="text-dark">esai:</strong> kosongkan opsi &amp; kunci, isi <span class="imp-code">rubrik</span>.</li>
                    <li><strong class="text-dark">poin:</strong> angka bobot soal (contoh: <span class="imp-code">5</span> atau <span class="imp-code">10</span>).</li>
                </ul>
            </div>
        </div>
    </div>
@endsection