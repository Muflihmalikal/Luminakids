@extends('layouts.ujian')

@section('title', 'Pengerjaan Ujian')

@section('aksi')
    <div class="d-flex align-items-center gap-2">
        <span id="status-simpan" class="badge bg-primary-subtle text-primary-emphasis" role="status">Tersimpan</span>
        <a href="{{ route('ujian.persiapan', $pendaftaran) }}" class="btn btn-masuk ujian-btn-kembali">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>
@endsection

@section('content')
<div class="d-flex flex-column gap-3"
     id="panel-sesi-ujian"
     data-sisa-detik="{{ $infoWaktu['sisa_detik'] }}"
     data-waktu-url="{{ route('ujian.waktu', ['pendaftaran' => $pendaftaran, 'sesi' => $sesi]) }}">

    <div id="banner-koneksi" class="alert alert-warning d-none align-items-center gap-2 mb-0" role="status">
        <i class="bi bi-wifi-off flex-shrink-0" aria-hidden="true"></i>
        <span id="pesan-koneksi">Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.</span>
    </div>

    <div class="ujian-card p-3 text-center">
        <span class="small text-secondary">{{ $kategori->nama }} &bull; Sisa Waktu</span>
        <div id="countdown-ujian" class="fs-2 fw-bold font-monospace text-navy">--:--:--</div>
        @if ($infoWaktu['batas_selesai_label'])
            @php
                $teksAlasanBatas = match ($infoWaktu['berakhir_karena'] ?? 'durasi') {
                    'jadwal' => 'mengikuti penutupan jadwal ujian',
                    'durasi_dan_jadwal' => 'durasi habis bersamaan dengan penutupan jadwal',
                    default => 'mengikuti durasi pengerjaan',
                };
            @endphp
            <p class="small text-secondary mb-1">
                Batas selesai:
                <strong id="label-batas-selesai">{{ $infoWaktu['batas_selesai_label'] }}</strong>
                ({{ config('app.timezone') }}) &mdash;
                <span id="label-berakhir-karena">{{ $teksAlasanBatas }}</span>.
            </p>
        @endif

        <p class="small text-secondary mb-0" id="status-sinkron-waktu">
            Terakhir sinkron dengan server: baru saja.
        </p>
    </div>

    <div id="ujian" class="row g-4" data-csrf="{{ csrf_token() }}">
        <div class="col-lg-8">
            @forelse ($daftarSoal as $soal)
                @php
                    $tipe = $soal->tipe instanceof \BackedEnum ? $soal->tipe->value : $soal->tipe;
                    $j = $jawaban->get($soal->id);
                    $dipilih = $tipe === 'esai' ? [] : (json_decode($j?->isi ?? '[]', true) ?: []);
                @endphp
                <section class="card soal mb-3" data-tipe="{{ $tipe }}" data-ragu="{{ $j?->ragu_ragu ? 1 : 0 }}"
                         data-url="{{ route('ujian.jawaban', ['pendaftaran' => $pendaftaran, 'sesi' => $sesi, 'soal' => $soal]) }}"
                         @if (! $loop->first) hidden @endif>
                    <div class="card-body p-4">
                        <span class="badge bg-primary-subtle text-primary-emphasis mb-3">
                            Soal {{ $loop->iteration }} &bull; {{ ['pg' => 'Pilihan Ganda', 'pg_kompleks' => 'Pilihan Ganda Kompleks', 'esai' => 'Esai'][$tipe] }}
                        </span>
                        <p class="soal-teks">{{ $soal->isi }}</p>

                        @if ($tipe === 'esai')
                            <textarea class="form-control" rows="5" maxlength="10000" aria-label="Jawabanmu">{{ $j?->isi }}</textarea>
                        @else
                            @foreach ($soal->opsi->sortBy('id')->values() as $opsi)
                                <label class="opsi-jawaban mb-2">
                                    <input type="{{ $tipe === 'pg' ? 'radio' : 'checkbox' }}" class="form-check-input"
                                           name="soal-{{ $soal->id }}" value="{{ $opsi->id }}" @checked(in_array($opsi->id, $dipilih))>
                                    <span>{{ chr(65 + $loop->index) }}. {{ $opsi->isi }}</span>
                                </label>
                            @endforeach
                        @endif
                    </div>
                </section>
            @empty
                <div class="alert alert-info">Soal untuk kategori ini belum tersedia.</div>
            @endforelse

            <div class="d-flex flex-wrap justify-content-between gap-2">
                <button type="button" class="btn btn-masuk" id="sebelumnya">&larr; Sebelumnya</button>
                <button type="button" class="btn btn-masuk" id="ragu" aria-pressed="false"><i class="bi bi-flag"></i> Ragu-ragu</button>
                <button type="button" class="btn btn-primary" id="selanjutnya">Selanjutnya &rarr;</button>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h2 class="h6">Navigasi Nomor Soal</h2>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ($daftarSoal as $soal)
                            <button type="button" class="btn nomor">{{ $loop->iteration }}</button>
                        @endforeach
                    </div>
                    <ul class="list-unstyled small mb-3">
                        <li><span class="badge text-bg-success" id="jml-dijawab">0</span> Sudah dijawab</li>
                        <li><span class="badge text-bg-accent" id="jml-ragu">0</span> Ragu-ragu</li>
                        <li><span class="badge text-bg-light border" id="jml-belum">0</span> Belum dijawab</li>
                        <li><span class="badge text-bg-primary">&nbsp;</span> Sedang dibuka</li>
                    </ul>
                    {{-- Pengumpulan jawaban dikerjakan pada FR-30 --}}
                    <button type="button" class="btn btn-primary w-100" disabled>Selesaikan Ujian</button>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const panel = document.getElementById('panel-sesi-ujian');
    const elCountdown = document.getElementById('countdown-ujian');
    const elBatas = document.getElementById('label-batas-selesai');
    const elStatus = document.getElementById('status-sinkron-waktu');
    const elBanner = document.getElementById('banner-koneksi');
    const elPesanKoneksi = document.getElementById('pesan-koneksi');

    if (!panel || !elCountdown) return;

    const waktuUrl = panel.dataset.waktuUrl;
    let sisaDetikAwal = Math.max(0, Number.parseInt(panel.dataset.sisaDetik || '0', 10));
    let targetPerfMs = performance.now() + (sisaDetikAwal * 1000);
    let sedangSinkron = false;
    let sudahCekHabis = false;

    const formatWaktu = (totalDetik) => {
        const jam = Math.floor(totalDetik / 3600);
        const menit = Math.floor((totalDetik % 3600) / 60);
        const detik = totalDetik % 60;

        return [jam, menit, detik]
            .map((angka) => String(angka).padStart(2, '0'))
            .join(':');
    };

    const tampilkanKoneksi = (terputus, pesan) => {
        if (!elBanner || !elPesanKoneksi) return;

        if (terputus) {
            elPesanKoneksi.textContent = pesan;
            elBanner.classList.remove('d-none');
            elBanner.classList.add('d-flex');
        } else {
            elBanner.classList.add('d-none');
            elBanner.classList.remove('d-flex');
        }
    };

    const sinkronkanWaktu = async () => {
        if (sedangSinkron || !waktuUrl) return;
        sedangSinkron = true;

        try {
            const res = await fetch(waktuUrl, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (res.status === 401 || res.status === 419 || res.redirected) {
                tampilkanKoneksi(true, 'Sesi login perlu dimuat ulang. Silakan muat ulang halaman ini.');
                return;
            }

            const data = await res.json();

            if (!res.ok) {
                if (data.redirect) {
                    window.location.assign(data.redirect);
                    return;
                }
                tampilkanKoneksi(true, data.pesan || 'Tidak dapat menyinkronkan waktu dengan server.');
                return;
            }

            sisaDetikAwal = Math.max(0, Number.parseInt(data.sisa_detik ?? 0, 10));
            targetPerfMs = performance.now() + (sisaDetikAwal * 1000);
            sudahCekHabis = false;

            if (elBatas && data.batas_selesai_label) {
                elBatas.textContent = data.batas_selesai_label;
                const elAlasan = document.getElementById('label-berakhir-karena');
            if (elAlasan && data.berakhir_karena) {
                const petaAlasan = {
                    jadwal: 'mengikuti penutupan jadwal ujian',
                    durasi_dan_jadwal: 'durasi habis bersamaan dengan penutupan jadwal',
                    durasi: 'mengikuti durasi pengerjaan',
                };
                elAlasan.textContent = petaAlasan[data.berakhir_karena] || petaAlasan.durasi;
            }
            }

            if (elStatus) {
                elStatus.textContent = 'Terakhir sinkron dengan server: ' + new Date().toLocaleTimeString();
            }

            tampilkanKoneksi(false, '');
            renderCountdown();
        } catch (err) {
            tampilkanKoneksi(true, 'Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.');
        } finally {
            sedangSinkron = false;
        }
    };

    const renderCountdown = () => {
        const sisa = Math.max(0, Math.ceil((targetPerfMs - performance.now()) / 1000));
        elCountdown.textContent = formatWaktu(sisa);

        if (sisa === 0 && !sudahCekHabis) {
            sudahCekHabis = true;
            sinkronkanWaktu();
        }
    };

    window.addEventListener('offline', () => {
        tampilkanKoneksi(true, 'Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.');
    });

    window.addEventListener('online', () => {
        sudahCekHabis = false;
        sinkronkanWaktu();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            sinkronkanWaktu();
        }
    });

    renderCountdown();
    setInterval(renderCountdown, 500);
    setInterval(sinkronkanWaktu, 30000);

    if (!navigator.onLine) {
        tampilkanKoneksi(true, 'Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.');
    }
})();
</script>
<script src="{{ asset('js/ujian.js') }}"></script>
@endpush