@extends('layouts.ujian')

@section('title', 'Persiapan Ujian')

@section('aksi')
    <a href="{{ Route::has('peserta.dashboard') ? route('peserta.dashboard') : url('/') }}"
       class="btn btn-masuk ujian-btn-kembali">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
        <span class="d-none d-lg-inline">Kembali ke Dashboard</span>
        <span class="d-none d-sm-inline d-lg-none">Kembali</span>
        <span class="d-sm-none">Dashboard</span>
    </a>
@endsection

@section('content')
<section class="py-2 py-md-3 mx-auto" style="max-width: 1140px;">
    <div class="card border rounded-4 shadow-sm overflow-hidden" style="border-color: #DCE3F2;">
        <div class="card-body p-4 p-md-5">
            <div class="ujian-persiapan d-flex flex-column gap-3">
                @if (! empty($peringatan))
                    <div class="alert {{ ($bisaLanjutkan ?? false) ? 'alert-info' : 'alert-warning' }} d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi {{ ($bisaLanjutkan ?? false) ? 'bi-info-circle-fill' : 'bi-clock-history' }} mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <div>{{ $peringatan }}</div>
                        </div>
                        @if (($bisaLanjutkan ?? false) && ! empty($sesiIni))
                            <a href="{{ route('ujian.kerjakan', ['pendaftaran' => $pendaftaran, 'sesi' => $sesiIni]) }}"
                               class="btn btn-primary btn-sm">
                                Lanjutkan Ujian
                            </a>
                        @endif
                    </div>
                @endif

                {{-- 1. Informasi Ujian --}}
                <section class="ujian-card overflow-hidden" aria-labelledby="judul-informasi-ujian">
                    <h2 id="judul-informasi-ujian" class="mb-0">
                        <button type="button"
                                class="ujian-accordion-trigger"
                                data-ujian-accordion="#panel-informasi-ujian"
                                aria-expanded="true"
                                aria-controls="panel-informasi-ujian">
                            <span class="d-flex align-items-center gap-2 min-w-0">
                                <span class="ujian-icon-box is-blue" aria-hidden="true">
                                    <i class="bi bi-book"></i>
                                </span>
                                <span class="ujian-card-title">1. Informasi Ujian</span>
                            </span>
                            <i class="bi bi-chevron-down ujian-chevron" aria-hidden="true"></i>
                        </button>
                    </h2>

                    <div id="panel-informasi-ujian" class="ujian-collapse collapse show">
                        <div class="ujian-card-body">
                            <div class="row g-2 g-md-3 mb-2 mb-md-3">
                                <div class="col-6 col-sm-3">
                                    <div class="ujian-stat h-100">
                                        <div class="ujian-stat-label">Mata Pelajaran</div>
                                        <div class="ujian-stat-value">{{ $kategori->nama }}</div>
                                    </div>
                                </div>

                                <div class="col-6 col-sm-3">
                                    <div class="ujian-stat h-100">
                                        <div class="ujian-stat-label">Jenjang / Kelas</div>
                                        <div class="ujian-stat-value">Kelas {{ $kelas }} SD</div>
                                    </div>
                                </div>

                                <div class="col-6 col-sm-3">
                                    <div class="ujian-stat h-100">
                                        <div class="ujian-stat-label">Jumlah Soal</div>
                                        <div class="ujian-stat-value">{{ $jumlahSoal }} Soal</div>
                                    </div>
                                </div>

                                <div class="col-6 col-sm-3">
                                    <div class="ujian-stat h-100">
                                        <div class="ujian-stat-label">Durasi Ujian</div>
                                        <div class="ujian-stat-value">{{ $kategori->durasi }} Menit</div>
                                    </div>
                                </div>
                            </div>

                            <div class="ujian-jenis-bar d-flex align-items-start gap-2">
                                <i class="bi bi-journal-text ujian-jenis-icon" aria-hidden="true"></i>
                                <div>
                                    <span class="fw-bold text-navy">Jenis Soal:</span>
                                    <span class="ujian-jenis-value">{{ $tipeSoal !== '-' ? $tipeSoal . '.' : '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Baris 2, 3, dan 4 --}}
                <div class="row g-3">
                    {{-- 2. Petunjuk Pengerjaan --}}
                    <div class="col-12 col-sm-6 col-lg-4">
                        <section class="ujian-card h-100 overflow-hidden" aria-labelledby="judul-petunjuk">
                            <h2 id="judul-petunjuk" class="mb-0">
                                <button type="button"
                                        class="ujian-accordion-trigger"
                                        data-ujian-accordion="#panel-petunjuk"
                                        aria-expanded="false"
                                        aria-controls="panel-petunjuk">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="ujian-icon-box is-blue" aria-hidden="true">
                                            <i class="bi bi-list-check"></i>
                                        </span>
                                        <span class="ujian-card-title">2. Petunjuk Pengerjaan</span>
                                    </span>
                                    <i class="bi bi-chevron-down ujian-chevron" aria-hidden="true"></i>
                                </button>
                            </h2>

                            <div id="panel-petunjuk" class="ujian-collapse collapse">
                                <div class="ujian-card-body">
                                    <ol class="list-unstyled mb-0 ujian-step-list">
                                        <li>
                                            <span class="ujian-step-num" aria-hidden="true">1</span>
                                            <span>Bacalah setiap soal dengan teliti sebelum menjawab.</span>
                                        </li>
                                        <li>
                                            <span class="ujian-step-num" aria-hidden="true">2</span>
                                            <span>Pilih jawaban yang paling tepat sesuai pertanyaan.</span>
                                        </li>
                                        <li>
                                            <span class="ujian-step-num" aria-hidden="true">3</span>
                                            <span>Kerjakan soal secara mandiri dan jujur.</span>
                                        </li>
                                        <li>
                                            <span class="ujian-step-num" aria-hidden="true">4</span>
                                            <span>Perhatikan waktu pengerjaan yang tersedia.</span>
                                        </li>
                                        <li>
                                            <span class="ujian-step-num" aria-hidden="true">5</span>
                                            <span>Periksa kembali jawaban dan pastikan semua soal terjawab.</span>
                                        </li>
                                    </ol>
                                </div>
                            </div>
                        </section>
                    </div>

                    {{-- 3. Tata Tertib Ujian --}}
                    <div class="col-12 col-sm-6 col-lg-4">
                        <section class="ujian-card h-100 overflow-hidden" aria-labelledby="judul-tata-tertib">
                            <h2 id="judul-tata-tertib" class="mb-0">
                                <button type="button"
                                        class="ujian-accordion-trigger"
                                        data-ujian-accordion="#panel-tata-tertib"
                                        aria-expanded="false"
                                        aria-controls="panel-tata-tertib">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="ujian-icon-box is-amber" aria-hidden="true">
                                            <i class="bi bi-award"></i>
                                        </span>
                                        <span class="ujian-card-title">3. Tata Tertib Ujian</span>
                                    </span>
                                    <i class="bi bi-chevron-down ujian-chevron" aria-hidden="true"></i>
                                </button>
                            </h2>

                            <div id="panel-tata-tertib" class="ujian-collapse collapse">
                                <div class="ujian-card-body">
                                    <ul class="list-unstyled mb-0 ujian-icon-list">
                                        <li>
                                            <i class="bi bi-clock ujian-item-icon is-muted" aria-hidden="true"></i>
                                            <span>Mengikuti ujian sesuai jadwal yang telah ditentukan.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-people ujian-item-icon is-muted" aria-hidden="true"></i>
                                            <span>Dilarang bekerja sama dengan peserta lain.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-slash-circle ujian-item-icon is-muted" aria-hidden="true"></i>
                                            <span>Tidak meminta bantuan orang lain saat menjawab soal.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-shield-check ujian-item-icon is-muted" aria-hidden="true"></i>
                                            <span>Menjaga ketertiban, kejujuran, dan kemandirian.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-card-checklist ujian-item-icon is-muted" aria-hidden="true"></i>
                                            <span>Mengikuti seluruh ketentuan yang ditetapkan panitia.</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </section>
                    </div>

                    {{-- 4. Aturan Sistem / Aturan Penggunaan Sistem --}}
                    <div class="col-12 col-lg-4">
                        <section class="ujian-card h-100 overflow-hidden" aria-labelledby="judul-aturan-sistem">
                            <h2 id="judul-aturan-sistem" class="mb-0">
                                <button type="button"
                                        class="ujian-accordion-trigger"
                                        data-ujian-accordion="#panel-aturan-sistem"
                                        aria-expanded="false"
                                        aria-controls="panel-aturan-sistem">
                                    <span class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="ujian-icon-box is-blue" aria-hidden="true">
                                            <i class="bi bi-laptop"></i>
                                        </span>
                                        <span class="ujian-card-title">
                                            <span class="d-none d-lg-inline">4. Aturan Sistem</span>
                                            <span class="d-lg-none">4. Aturan Penggunaan Sistem</span>
                                        </span>
                                    </span>
                                    <i class="bi bi-chevron-down ujian-chevron" aria-hidden="true"></i>
                                </button>
                            </h2>

                            <div id="panel-aturan-sistem" class="ujian-collapse collapse">
                                <div class="ujian-card-body">
                                    <ul class="list-unstyled mb-0 ujian-icon-list ujian-sistem-grid">
                                        <li>
                                            <i class="bi bi-globe ujian-item-icon is-blue" aria-hidden="true"></i>
                                            <span>Ujian dibuka di browser website Lumina Kids.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-wifi ujian-item-icon is-blue" aria-hidden="true"></i>
                                            <span>Pastikan koneksi internet stabil selama ujian.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-cloud-check ujian-item-icon is-blue" aria-hidden="true"></i>
                                            <span>Jawaban tersimpan otomatis setiap memilih atau mengetik.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-exclamation-triangle ujian-item-icon is-blue" aria-hidden="true"></i>
                                            <span>Hindari berpindah tab atau menutup halaman sebelum selesai.</span>
                                        </li>
                                        <li>
                                            <i class="bi bi-headset ujian-item-icon is-blue" aria-hidden="true"></i>
                                            <span>Jika ada kendala teknis, segera hubungi panitia.</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Baris 5 dan 6 --}}
                <form method="POST"
                      action="{{ route('ujian.mulai', $pendaftaran) }}"
                      id="form-mulai-ujian"
                      data-bisa-mulai="{{ $bisaMulai ? '1' : '0' }}">
                    @csrf

                    <div class="row g-3">
                        {{-- 5. Konfirmasi Kesiapan Peserta --}}
                        <div class="col-12 col-sm-6 col-lg-7">
                            <section class="ujian-card h-100 p-3 p-md-4" aria-labelledby="judul-konfirmasi">
                                <h2 id="judul-konfirmasi" class="d-flex align-items-center gap-2 mb-3">
                                    <span class="ujian-icon-box is-blue" aria-hidden="true">
                                        <i class="bi bi-check-circle"></i>
                                    </span>
                                    <span class="ujian-card-title">
                                        <span class="d-none d-lg-inline">5. Konfirmasi Kesiapan Peserta</span>
                                        <span class="d-lg-none">5. Konfirmasi Kesiapan</span>
                                    </span>
                                </h2>

                                <label for="konfirmasi_siap" class="ujian-konfirmasi-card w-100">
                                    <input
                                        class="form-check-input @error('konfirmasi_siap') is-invalid @enderror"
                                        type="checkbox"
                                        id="konfirmasi_siap"
                                        name="konfirmasi_siap"
                                        value="1"
                                        @checked(old('konfirmasi_siap'))
                                        @disabled(! $bisaMulai)
                                    >
                                    <span>
                                        Saya sudah membaca petunjuk, menyiapkan perangkat &amp; internet, dan siap mengerjakan
                                        ujian secara jujur serta mandiri.
                                    </span>
                                </label>
                                @error('konfirmasi_siap')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </section>
                        </div>

                        {{-- 6. Masukkan Token Ujian --}}
                        <div class="col-12 col-sm-6 col-lg-5">
                            <section class="ujian-card h-100 p-3 p-md-4" aria-labelledby="judul-token">
                                <h2 id="judul-token" class="d-flex align-items-center gap-2 mb-3">
                                    <span class="ujian-icon-box is-amber" aria-hidden="true">
                                        <i class="bi bi-key"></i>
                                    </span>
                                    <span class="ujian-card-title">6. Masukkan Token Ujian</span>
                                </h2>

                                <label for="token" class="form-label ujian-token-label mb-1">Token dari Dashboard</label>
                                <div class="d-flex flex-column flex-lg-row gap-2 align-items-stretch">
                                    <input
                                        type="text"
                                        id="token"
                                        name="token"
                                        value="{{ old('token') }}"
                                        class="form-control token-ujian flex-grow-1 @error('token') is-invalid @enderror"
                                        placeholder="LUMINA-4829"
                                        maxlength="32"
                                        autocomplete="off"
                                        spellcheck="false"
                                        @disabled(! $bisaMulai)
                                    >
                                    <button
                                        type="submit"
                                        id="btn-mulai-ujian"
                                        class="btn btn-primary ujian-btn-mulai flex-shrink-0"
                                        disabled
                                    >
                                        <i class="bi bi-play-fill me-1" aria-hidden="true"></i> Mulai Ujian
                                    </button>
                                </div>
                                @error('token')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </section>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const initPersiapan = () => {
        const mqMobile = window.matchMedia('(max-width: 575.98px)');
        const triggers = Array.from(document.querySelectorAll('[data-ujian-accordion]'));

        const syncAccordionMode = () => {
            const isMobile = mqMobile.matches;

            triggers.forEach((btn) => {
                const target = document.querySelector(btn.dataset.ujianAccordion);
                if (!target) return;

                if (isMobile) {
                    btn.setAttribute('tabindex', '0');
                    btn.setAttribute('aria-expanded', target.classList.contains('show') ? 'true' : 'false');
                } else {
                    btn.setAttribute('tabindex', '-1');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        };

        triggers.forEach((btn) => {
            const target = document.querySelector(btn.dataset.ujianAccordion);
            if (!target) return;

            target.addEventListener('shown.bs.collapse', () => {
                if (mqMobile.matches) btn.setAttribute('aria-expanded', 'true');
            });

            target.addEventListener('hidden.bs.collapse', () => {
                if (mqMobile.matches) btn.setAttribute('aria-expanded', 'false');
            });

            btn.addEventListener('click', () => {
                if (!mqMobile.matches || typeof bootstrap === 'undefined') return;
                bootstrap.Collapse.getOrCreateInstance(target, { toggle: false }).toggle();
            });
        });

        mqMobile.addEventListener('change', syncAccordionMode);
        syncAccordionMode();

        const form = document.getElementById('form-mulai-ujian');
        const checkbox = document.getElementById('konfirmasi_siap');
        const tokenInput = document.getElementById('token');
        const submitBtn = document.getElementById('btn-mulai-ujian');

        if (!form || !checkbox || !tokenInput || !submitBtn) return;

        const bisaMulai = form.dataset.bisaMulai === '1';

        const syncSubmit = () => {
            submitBtn.disabled = !bisaMulai || !checkbox.checked || tokenInput.value.trim().length === 0;
        };

        checkbox.addEventListener('change', syncSubmit);
        tokenInput.addEventListener('input', syncSubmit);
        window.addEventListener('pageshow', syncSubmit);
        syncSubmit();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPersiapan);
    } else {
        initPersiapan();
    }
})();
</script>
@endpush