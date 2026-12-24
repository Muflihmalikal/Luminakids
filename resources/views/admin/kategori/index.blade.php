@extends('layouts.admin')

@section('title', 'Kategori, Jadwal & Grup WA')
@section('page-title', 'Kategori, Jadwal & Grup WA')
@section('page-subtitle', 'Tambah, ubah, dan nonaktifkan bidang lomba tanpa mengubah kode')

@section('page-actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahKategori">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Kategori</span>
    </button>
@endsection

@section('content')
    @php
        $formModeOld = old('_form_mode');
        $editIdOld = (int) old('_edit_id');
        $isCreateError = $errors->any() && $formModeOld === 'create';
        $isEditError = $errors->any() && $formModeOld === 'edit' && $editIdOld > 0;
        $adaFilter = $statusFilter !== 'semua' || $kelasFilter !== '' || $kataKunci !== '';
    @endphp

    {{-- Kartu KPI (grid 12 kolom, jarak 24px via g-4) --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="small fw-semibold text-secondary mb-1">Kategori Aktif</div>
                        <div class="h3 mb-1">{{ $totalAktif }} Kategori</div>
                        <a href="{{ route('admin.kategori.index', ['status' => 'aktif']) }}"
                           class="small fw-bold text-decoration-none">
                            Klik untuk filter aktif &rarr;
                        </a>
                    </div>
                    <div class="kpi-icon-tile bg-success-subtle text-success-emphasis border border-success-subtle">
                        <i class="bi bi-toggle-on" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="small fw-semibold text-secondary mb-1">Kategori Nonaktif</div>
                        <div class="h3 mb-1">{{ $totalNonaktif }} Kategori</div>
                        <a href="{{ route('admin.kategori.index', ['status' => 'nonaktif']) }}"
                           class="small fw-bold text-decoration-none">
                            Klik untuk filter nonaktif &rarr;
                        </a>
                    </div>
                    <div class="kpi-icon-tile bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">
                        <i class="bi bi-toggle-off" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="small fw-semibold text-secondary mb-1">Grup WA Terpasang</div>
                        <div class="h3 mb-1">{{ $totalGrupWa }} Grup</div>
                        <div class="small text-secondary">Terbuka otomatis setelah Lunas</div>
                    </div>
                    <div class="kpi-icon-tile bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Card Utama: Filter, Pencarian, Toggle Tabel/Kartu, Data --}}
    <div class="card">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-xl-row align-items-stretch align-items-xl-center justify-content-between gap-3 mb-4">
                {{-- Filter status --}}
                <div class="d-flex flex-wrap gap-2" role="navigation" aria-label="Filter status kategori">
                    <a href="{{ route('admin.kategori.index', array_filter(['kelas' => $kelasFilter, 'q' => $kataKunci])) }}"
                       class="filter-pill {{ $statusFilter === 'semua' ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="count-chip">{{ $totalSemua }}</span>
                    </a>
                    <a href="{{ route('admin.kategori.index', array_filter(['status' => 'aktif', 'kelas' => $kelasFilter, 'q' => $kataKunci])) }}"
                       class="filter-pill {{ $statusFilter === 'aktif' ? 'active' : '' }}">
                        <span>Aktif</span>
                        <span class="count-chip">{{ $totalAktif }}</span>
                    </a>
                    <a href="{{ route('admin.kategori.index', array_filter(['status' => 'nonaktif', 'kelas' => $kelasFilter, 'q' => $kataKunci])) }}"
                       class="filter-pill {{ $statusFilter === 'nonaktif' ? 'active' : '' }}">
                        <span>Nonaktif</span>
                        <span class="count-chip">{{ $totalNonaktif }}</span>
                    </a>
                </div>

                {{-- Filter kelas + pencarian --}}
                <form method="GET" action="{{ route('admin.kategori.index') }}" class="d-flex flex-wrap gap-2" role="search">
                    @if ($statusFilter !== 'semua')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <select name="kelas"
                            class="form-select"
                            style="width: auto; min-width: 145px;"
                            aria-label="Filter jenjang kelas"
                            onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kelasOpt)
                            <option value="{{ $kelasOpt }}" @selected($kelasFilter === $kelasOpt)>
                                Kelas {{ $kelasOpt }}
                            </option>
                        @endforeach
                    </select>

                    <div class="input-group" style="width: auto; min-width: 220px;">
                        <input type="search"
                               name="q"
                               value="{{ $kataKunci }}"
                               class="form-control"
                               placeholder="Cari nama atau kelas..."
                               aria-label="Cari nama kategori atau kelas">
                        <button type="submit" class="btn btn-masuk px-3">Cari</button>
                    </div>
                </form>
            </div>

            {{-- Toggle Tampilan Tabel / Kartu --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="small text-secondary">
                    Menampilkan <strong>{{ $daftarKategori->count() }}</strong> dari <strong>{{ $daftarKategori->total() }}</strong> kategori
                </div>
                <ul class="nav nav-pills view-switch gap-2" id="viewSwitchTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active"
                                id="btn-tab-tabel"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-tabel"
                                type="button"
                                role="tab"
                                aria-controls="pane-tabel"
                                aria-selected="true">
                            <i class="bi bi-list-ul" aria-hidden="true"></i>
                            <span>Tabel</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link"
                                id="btn-tab-kartu"
                                data-bs-toggle="pill"
                                data-bs-target="#pane-kartu"
                                type="button"
                                role="tab"
                                aria-controls="pane-kartu"
                                aria-selected="false">
                            <i class="bi bi-mortarboard" aria-hidden="true"></i>
                            <span>Kartu</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="viewSwitchContent">
                {{-- Tampilan Tabel --}}
                <div class="tab-pane fade show active" id="pane-tabel" role="tabpanel" aria-labelledby="btn-tab-tabel">
                    <div class="table-responsive rounded-3 border">
                        <table class="table table-hover table-admin mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Kategori &amp; Jenjang</th>
                                    <th scope="col">Biaya &amp; Durasi</th>
                                    <th scope="col">Jadwal Ujian</th>
                                    <th scope="col">Grup WA</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daftarKategori as $kategori)
                                    @php
                                        $biayaAngka = (float) $kategori->biaya;
                                        $biayaLabel = fmod($biayaAngka, 1.0) == 0.0
                                            ? 'Rp ' . number_format($biayaAngka, 0, ',', '.')
                                            : 'Rp ' . number_format($biayaAngka, 2, ',', '.');
                                        $inisial = collect(explode(' ', trim($kategori->nama)))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                                            ->implode('');
                                        $linkAman = $kategori->link_grup
                                            && (str_starts_with($kategori->link_grup, 'https://') || str_starts_with($kategori->link_grup, 'http://'));
                                    @endphp
                                    <tr class="{{ $kategori->is_aktif ? '' : 'table-light' }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar-circle {{ $kategori->is_aktif ? 'avatar-blue' : 'avatar-muted' }}">
                                                    {{ $inisial }}
                                                </div>
                                                <div>
                                                    <div class="fw-bold" style="color: var(--lk-navy);">
                                                        {{ $kategori->nama }}
                                                    </div>
                                                    <div class="small text-secondary">
                                                        Kelas {{ $kategori->kelas }}
                                                        &bull; {{ $kategori->soal_count }} soal di bank
                                                        &bull; {{ $kategori->pendaftaran_count }} pendaftar
                                                    </div>
                                                    @if ($kategori->paket->isNotEmpty())
                                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                                            @foreach ($kategori->paket as $paket)
                                                                <span class="badge bg-accent-soft">{{ $paket->nama }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="fw-bold" style="color: var(--lk-navy);">{{ $biayaLabel }}</div>
                                            <div class="small text-secondary">
                                                {{ $kategori->durasi }} menit
                                                &bull; target {{ $kategori->jumlah_soal ?? 0 }} soal
                                            </div>
                                        </td>

                                        <td>
                                            <div class="small">
                                                <div><strong>Mulai:</strong> {{ $kategori->mulai?->format('d M Y, H:i') ?? '[TANGGAL]' }}</div>
                                                <div><strong>Selesai:</strong> {{ $kategori->selesai?->format('d M Y, H:i') ?? '[TANGGAL]' }}</div>
                                            </div>
                                        </td>

                                        <td>
                                            @if ($linkAman)
                                                <a href="{{ $kategori->link_grup }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="btn btn-masuk btn-sm">
                                                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                                    <span>Buka Link</span>
                                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                                </a>
                                            @else
                                                <span class="small text-secondary">Belum diisi</span>
                                            @endif
                                        </td>

                                        <td>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <x-chip-status :status="$kategori->is_aktif ? 'aktif' : 'nonaktif'" />
                                                <x-chip-status :status="$kategori->hasil_dipublikasikan ? 'dipublikasikan' : 'belum_dipublikasikan'" />
                                            </div>
                                        </td>

                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                                <button type="button"
                                                        class="btn btn-masuk btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEditKategori"
                                                        data-id="{{ $kategori->id }}"
                                                        data-update-url="{{ route('admin.kategori.update', $kategori) }}"
                                                        data-nama="{{ $kategori->nama }}"
                                                        data-kelas="{{ $kategori->kelas }}"
                                                        data-biaya="{{ $kategori->biaya }}"
                                                        data-durasi="{{ $kategori->durasi }}"
                                                        data-jumlah-soal="{{ $kategori->jumlah_soal ?? 0 }}"
                                                        data-mulai="{{ $kategori->mulai?->format('Y-m-d\TH:i') }}"
                                                        data-selesai="{{ $kategori->selesai?->format('Y-m-d\TH:i') }}"
                                                        data-link-grup="{{ $kategori->link_grup ?? '' }}"
                                                        data-aktif="{{ $kategori->is_aktif ? '1' : '0' }}"
                                                        data-hasil="{{ $kategori->hasil_dipublikasikan ? '1' : '0' }}">
                                                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                                    <span>Ubah</span>
                                                </button>

                                                <button type="button"
                                                        class="btn btn-sm {{ $kategori->is_aktif ? 'btn-outline-danger' : 'btn-success' }}"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalToggleKategori"
                                                        data-toggle-url="{{ route('admin.kategori.toggle-aktif', $kategori) }}"
                                                        data-nama="{{ $kategori->nama }}"
                                                        data-kelas="{{ $kategori->kelas }}"
                                                        data-aktif="{{ $kategori->is_aktif ? '1' : '0' }}"
                                                        data-soal-count="{{ $kategori->soal_count }}"
                                                        data-pendaftaran-count="{{ $kategori->pendaftaran_count }}"
                                                        data-paket-count="{{ $kategori->paket_count }}">
                                                    <i class="bi {{ $kategori->is_aktif ? 'bi-slash-circle' : 'bi-toggle-on' }}" aria-hidden="true"></i>
                                                    <span>{{ $kategori->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <i class="bi bi-question-circle fs-1 text-secondary d-block mb-2" aria-hidden="true"></i>
                                            <div class="fw-bold mb-1" style="color: var(--lk-navy);">Belum ada kategori ditemukan</div>
                                            <p class="small text-secondary mb-3">
                                                @if ($adaFilter)
                                                    Coba ubah filter status, kelas, atau kata kunci pencarian.
                                                @else
                                                    Tambahkan kategori lomba pertama Anda menggunakan tombol di atas.
                                                @endif
                                            </p>
                                            @if ($adaFilter)
                                                <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-primary btn-sm">
                                                    Reset Filter
                                                </a>
                                            @else
                                                <button type="button"
                                                        class="btn btn-primary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalTambahKategori">
                                                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                                    <span>Tambah Kategori</span>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tampilan Kartu (memakai components/kartu-kategori-admin.blade.php) --}}
                <div class="tab-pane fade" id="pane-kartu" role="tabpanel" aria-labelledby="btn-tab-kartu">
                    @if ($daftarKategori->isEmpty())
                        <div class="text-center py-5 border rounded-3">
                            <i class="bi bi-question-circle fs-1 text-secondary d-block mb-2" aria-hidden="true"></i>
                            <div class="fw-bold mb-1" style="color: var(--lk-navy);">Belum ada kategori ditemukan</div>
                            <p class="small text-secondary mb-0">Ubah filter atau tambahkan kategori baru.</p>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($daftarKategori as $kategori)
                                <div class="col-12 col-md-6 col-xl-4">
                                    <x-kartu-kategori-admin :kategori="$kategori" :show-link-grup="true">
                                        <button type="button"
                                                class="btn btn-masuk btn-sm flex-fill"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditKategori"
                                                data-id="{{ $kategori->id }}"
                                                data-update-url="{{ route('admin.kategori.update', $kategori) }}"
                                                data-nama="{{ $kategori->nama }}"
                                                data-kelas="{{ $kategori->kelas }}"
                                                data-biaya="{{ $kategori->biaya }}"
                                                data-durasi="{{ $kategori->durasi }}"
                                                data-jumlah-soal="{{ $kategori->jumlah_soal ?? 0 }}"
                                                data-mulai="{{ $kategori->mulai?->format('Y-m-d\TH:i') }}"
                                                data-selesai="{{ $kategori->selesai?->format('Y-m-d\TH:i') }}"
                                                data-link-grup="{{ $kategori->link_grup ?? '' }}"
                                                data-aktif="{{ $kategori->is_aktif ? '1' : '0' }}"
                                                data-hasil="{{ $kategori->hasil_dipublikasikan ? '1' : '0' }}">
                                            <span>Ubah</span>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm flex-fill {{ $kategori->is_aktif ? 'btn-outline-danger' : 'btn-success' }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalToggleKategori"
                                                data-toggle-url="{{ route('admin.kategori.toggle-aktif', $kategori) }}"
                                                data-nama="{{ $kategori->nama }}"
                                                data-kelas="{{ $kategori->kelas }}"
                                                data-aktif="{{ $kategori->is_aktif ? '1' : '0' }}"
                                                data-soal-count="{{ $kategori->soal_count }}"
                                                data-pendaftaran-count="{{ $kategori->pendaftaran_count }}"
                                                data-paket-count="{{ $kategori->paket_count }}">
                                            <span>{{ $kategori->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                        </button>
                                    </x-kartu-kategori-admin>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @if ($daftarKategori->hasPages())
                <div class="mt-4 d-flex justify-content-end">
                    {{ $daftarKategori->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>

    <datalist id="opsiKelasKategori">
        <option value="1-2"></option>
        <option value="1-3"></option>
        <option value="3-4"></option>
        <option value="4-6"></option>
        <option value="5-6"></option>
        <option value="1-6"></option>
    </datalist>

    {{-- Modal Tambah Kategori --}}
    <div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" action="{{ route('admin.kategori.store') }}" class="modal-content form-with-loading">
                @csrf
                <input type="hidden" name="_form_mode" value="create">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modalTambahLabel">Tambah Kategori Baru</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="addNama" class="form-label">Nama Kategori</label>
                            <input type="text"
                                   id="addNama"
                                   name="nama"
                                   class="form-control @if($isCreateError) @error('nama') is-invalid @enderror @endif"
                                   placeholder="Contoh: Matematika Logika"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('nama') : '' }}">
                            @if ($isCreateError)
                                @error('nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="addKelas" class="form-label">Jenjang Kelas</label>
                            <input type="text"
                                   id="addKelas"
                                   name="kelas"
                                   list="opsiKelasKategori"
                                   class="form-control @if($isCreateError) @error('kelas') is-invalid @enderror @endif"
                                   placeholder="Contoh: 4-6"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('kelas') : '' }}">
                            @if ($isCreateError)
                                @error('kelas')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="addBiaya" class="form-label">Biaya (Rp)</label>
                            <input type="number"
                                   id="addBiaya"
                                   name="biaya"
                                   step="0.01"
                                   min="0"
                                   class="form-control @if($isCreateError) @error('biaya') is-invalid @enderror @endif"
                                   placeholder="50000"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('biaya') : '' }}">
                            @if ($isCreateError)
                                @error('biaya')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="addDurasi" class="form-label">Durasi (menit)</label>
                            <input type="number"
                                   id="addDurasi"
                                   name="durasi"
                                   min="5"
                                   max="360"
                                   class="form-control @if($isCreateError) @error('durasi') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('durasi', 60) : 60 }}">
                            @if ($isCreateError)
                                @error('durasi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="addJumlahSoal" class="form-label">Jumlah Soal</label>
                            <input type="number"
                                   id="addJumlahSoal"
                                   name="jumlah_soal"
                                   min="0"
                                   max="500"
                                   class="form-control @if($isCreateError) @error('jumlah_soal') is-invalid @enderror @endif"
                                   placeholder="0"
                                   value="{{ $formModeOld === 'create' ? old('jumlah_soal') : '' }}">
                            <div class="form-text">Isi 0 atau kosongkan bila belum ditentukan.</div>
                            @if ($isCreateError)
                                @error('jumlah_soal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="addMulai" class="form-label">Jadwal Mulai</label>
                            <input type="datetime-local"
                                   id="addMulai"
                                   name="mulai"
                                   class="form-control @if($isCreateError) @error('mulai') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('mulai') : '' }}">
                            @if ($isCreateError)
                                @error('mulai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="addSelesai" class="form-label">Jadwal Selesai</label>
                            <input type="datetime-local"
                                   id="addSelesai"
                                   name="selesai"
                                   class="form-control @if($isCreateError) @error('selesai') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'create' ? old('selesai') : '' }}">
                            @if ($isCreateError)
                                @error('selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12">
                            <label for="addLinkGrup" class="form-label">Tautan Grup WhatsApp (opsional)</label>
                            <input type="url"
                                   id="addLinkGrup"
                                   name="link_grup"
                                   class="form-control @if($isCreateError) @error('link_grup') is-invalid @enderror @endif"
                                   placeholder="https://chat.whatsapp.com/..."
                                   value="{{ $formModeOld === 'create' ? old('link_grup') : '' }}">
                            <div class="form-text">Tautan ini hanya tampil kepada peserta setelah pembayaran Lunas.</div>
                            @if ($isCreateError)
                                @error('link_grup')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="addAktif"
                                       name="is_aktif"
                                       value="1"
                                       @checked($formModeOld === 'create' ? (bool) old('is_aktif', true) : true)>
                                <label class="form-check-label fw-bold" for="addAktif">Aktifkan kategori</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="addHasil"
                                       name="hasil_dipublikasikan"
                                       value="1"
                                       @checked($formModeOld === 'create' ? (bool) old('hasil_dipublikasikan', false) : false)>
                                <label class="form-check-label fw-bold" for="addHasil">Publikasikan hasil/skor</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-masuk" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ubah Kategori --}}
    <div class="modal fade" id="modalEditKategori" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST"
                  id="formEditKategori"
                  action="{{ $isEditError ? route('admin.kategori.update', $editIdOld) : '' }}"
                  class="modal-content form-with-loading">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_mode" value="edit">
                <input type="hidden" name="_edit_id" id="editId" value="{{ $isEditError ? $editIdOld : '' }}">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modalEditLabel">Ubah Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="editNama" class="form-label">Nama Kategori</label>
                            <input type="text"
                                   id="editNama"
                                   name="nama"
                                   class="form-control @if($isEditError) @error('nama') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('nama') : '' }}">
                            @if ($isEditError)
                                @error('nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="editKelas" class="form-label">Jenjang Kelas</label>
                            <input type="text"
                                   id="editKelas"
                                   name="kelas"
                                   list="opsiKelasKategori"
                                   class="form-control @if($isEditError) @error('kelas') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('kelas') : '' }}">
                            @if ($isEditError)
                                @error('kelas')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="editBiaya" class="form-label">Biaya (Rp)</label>
                            <input type="number"
                                   id="editBiaya"
                                   name="biaya"
                                   step="0.01"
                                   min="0"
                                   class="form-control @if($isEditError) @error('biaya') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('biaya') : '' }}">
                            @if ($isEditError)
                                @error('biaya')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="editDurasi" class="form-label">Durasi (menit)</label>
                            <input type="number"
                                   id="editDurasi"
                                   name="durasi"
                                   min="5"
                                   max="360"
                                   class="form-control @if($isEditError) @error('durasi') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('durasi') : '' }}">
                            @if ($isEditError)
                                @error('durasi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="editJumlahSoal" class="form-label">Jumlah Soal</label>
                            <input type="number"
                                   id="editJumlahSoal"
                                   name="jumlah_soal"
                                   min="0"
                                   max="500"
                                   class="form-control @if($isEditError) @error('jumlah_soal') is-invalid @enderror @endif"
                                   placeholder="0"
                                   value="{{ $formModeOld === 'edit' ? old('jumlah_soal') : '' }}">
                            @if ($isEditError)
                                @error('jumlah_soal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="editMulai" class="form-label">Jadwal Mulai</label>
                            <input type="datetime-local"
                                   id="editMulai"
                                   name="mulai"
                                   class="form-control @if($isEditError) @error('mulai') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('mulai') : '' }}">
                            @if ($isEditError)
                                @error('mulai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="editSelesai" class="form-label">Jadwal Selesai</label>
                            <input type="datetime-local"
                                   id="editSelesai"
                                   name="selesai"
                                   class="form-control @if($isEditError) @error('selesai') is-invalid @enderror @endif"
                                   required
                                   value="{{ $formModeOld === 'edit' ? old('selesai') : '' }}">
                            @if ($isEditError)
                                @error('selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12">
                            <label for="editLinkGrup" class="form-label">Tautan Grup WhatsApp (opsional)</label>
                            <input type="url"
                                   id="editLinkGrup"
                                   name="link_grup"
                                   class="form-control @if($isEditError) @error('link_grup') is-invalid @enderror @endif"
                                   placeholder="https://chat.whatsapp.com/..."
                                   value="{{ $formModeOld === 'edit' ? old('link_grup') : '' }}">
                            @if ($isEditError)
                                @error('link_grup')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="editAktif"
                                       name="is_aktif"
                                       value="1"
                                       @checked($formModeOld === 'edit' ? (bool) old('is_aktif', false) : true)>
                                <label class="form-check-label fw-bold" for="editAktif">Aktifkan kategori</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="editHasil"
                                       name="hasil_dipublikasikan"
                                       value="1"
                                       @checked($formModeOld === 'edit' ? (bool) old('hasil_dipublikasikan', false) : false)>
                                <label class="form-check-label fw-bold" for="editHasil">Publikasikan hasil/skor</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-masuk" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Aktifkan / Nonaktifkan --}}
    <div class="modal fade" id="modalToggleKategori" tabindex="-1" aria-labelledby="modalToggleLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formToggleKategori" action="" class="modal-content form-with-loading">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modalToggleLabel">Konfirmasi Status Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p id="toggleMessage" class="mb-3">-</p>
                    <div id="toggleImpact" class="p-3 rounded-3 border bg-warning-subtle border-warning-subtle small text-warning-emphasis d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-masuk" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnToggleConfirm" class="btn btn-danger">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Modal Ubah Kategori
    const modalEdit = document.getElementById('modalEditKategori');
    if (modalEdit) {
        modalEdit.addEventListener('show.bs.modal', (event) => {
            const btn = event.relatedTarget;
            if (!btn) return; // Biarkan input & tanda error saat dibuka ulang akibat validasi gagal

            modalEdit.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

            document.getElementById('formEditKategori').action = btn.dataset.updateUrl || '';
            document.getElementById('editId').value = btn.dataset.id || '';
            document.getElementById('editNama').value = btn.dataset.nama || '';
            document.getElementById('editKelas').value = btn.dataset.kelas || '';
            document.getElementById('editBiaya').value = btn.dataset.biaya || '';
            document.getElementById('editDurasi').value = btn.dataset.durasi || '';
            document.getElementById('editJumlahSoal').value = btn.dataset.jumlahSoal ?? '0';
            document.getElementById('editMulai').value = btn.dataset.mulai || '';
            document.getElementById('editSelesai').value = btn.dataset.selesai || '';
            document.getElementById('editLinkGrup').value = btn.dataset.linkGrup || '';
            document.getElementById('editAktif').checked = btn.dataset.aktif === '1';
            document.getElementById('editHasil').checked = btn.dataset.hasil === '1';
        });
    }

    // Modal Konfirmasi Aktifkan / Nonaktifkan
    const modalToggle = document.getElementById('modalToggleKategori');
    if (modalToggle) {
        modalToggle.addEventListener('show.bs.modal', (event) => {
            const btn = event.relatedTarget;
            if (!btn) return;

            const sedangAktif = btn.dataset.aktif === '1';
            const nama = btn.dataset.nama || '';
            const kelas = btn.dataset.kelas || '';
            const soalCount = Number(btn.dataset.soalCount || 0);
            const pendaftaranCount = Number(btn.dataset.pendaftaranCount || 0);
            const paketCount = Number(btn.dataset.paketCount || 0);

            document.getElementById('formToggleKategori').action = btn.dataset.toggleUrl || '';
            document.getElementById('modalToggleLabel').textContent = sedangAktif
                ? 'Nonaktifkan Kategori'
                : 'Aktifkan Kategori';

            const msg = document.getElementById('toggleMessage');
            msg.textContent = sedangAktif
                ? `Nonaktifkan kategori "${nama}" (Kelas ${kelas})? Data tidak akan dihapus, hanya disembunyikan dari pendaftaran baru.`
                : `Aktifkan kembali kategori "${nama}" (Kelas ${kelas}) agar tampil kembali untuk pendaftaran?`;

            const impact = document.getElementById('toggleImpact');
            if (sedangAktif && (soalCount > 0 || pendaftaranCount > 0 || paketCount > 0)) {
                impact.textContent = `Catatan: kategori ini terhubung dengan ${soalCount} soal, ${pendaftaranCount} pendaftaran, dan ${paketCount} paket. Seluruh data lama tetap tersimpan.`;
                impact.classList.remove('d-none');
            } else {
                impact.classList.add('d-none');
            }

            const confirmBtn = document.getElementById('btnToggleConfirm');
            confirmBtn.className = sedangAktif ? 'btn btn-danger' : 'btn btn-success';
            confirmBtn.textContent = sedangAktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';
        });
    }

    // Status memuat (loading) pada submit formulir
    document.querySelectorAll('.form-with-loading').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                const spinner = document.createElement('span');
                spinner.className = 'spinner-border spinner-border-sm';
                spinner.setAttribute('aria-hidden', 'true');
                submitBtn.prepend(spinner);
            }
        });
    });

    // Buka ulang modal otomatis bila validasi server gagal
    @if ($isCreateError)
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahKategori')).show();
    @elseif ($isEditError)
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKategori')).show();
    @endif
});
</script>
@endpush