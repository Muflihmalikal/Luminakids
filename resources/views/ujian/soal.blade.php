@extends('layouts.ujian')

@section('title', 'Pengerjaan Ujian')

@section('aksi')
    <a href="{{ route('ujian.persiapan', $pendaftaran) }}" class="btn btn-masuk ujian-btn-kembali">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
    </a>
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

    <div class="ujian-card p-4 p-md-5 text-center">
        <h1 class="h4 fw-bold text-navy mb-2">Sesi Ujian Aktif</h1>
        <p class="text-secondary mb-3">{{ $kategori->nama }}</p>

        <div class="d-inline-flex flex-column align-items-center px-4 py-3 rounded-3 bg-light border mb-3">
            <span class="small text-secondary mb-1">Sisa Waktu (Sinkron Server)</span>
            <span id="countdown-ujian" class="fs-2 fw-bold font-monospace text-navy">--:--:--</span>
        </div>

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
@endpush