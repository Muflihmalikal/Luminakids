@extends('layouts.ujian')

@section('title', 'Pengerjaan Ujian')

@section('aksi')
    <div class="d-flex flex-grow-1 flex-wrap align-items-center justify-content-between gap-2 ms-3">
        <div class="lh-sm">
            <div class="fw-bold text-navy">{{ $kategori->nama }}@if ($pendaftaran->peserta) &mdash; Kelas {{ $pendaftaran->peserta->kelas }} SD @endif</div>
            <small class="text-secondary">{{ auth()->user()?->name ?? 'Peserta Contoh' }}</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="status-simpan" class="badge bg-success-subtle text-success border border-success-subtle" role="status">Tersimpan</span>
            <span class="badge bg-primary-subtle text-primary-emphasis">Fokus Tab Tercatat: <span id="jumlah-keluar">{{ \App\Models\AuditLog::where('sesi_id', $sesi->id)->count() }}</span>x</span>
            <span class="badge text-bg-accent font-monospace fs-6"><i class="bi bi-stopwatch" aria-hidden="true"></i> <span id="countdown-ujian">--:--</span></span>
        </div>
    </div>
@endsection

@section('content')
<style>
    #ujian .card-nav { border-radius: 1rem; }
    #ujian .nomor { width: 44px; padding: 0; }
    #ujian #ragu { background: var(--lk-accent-soft); border-color: var(--lk-accent); color: #584400; }
    #ujian #ragu.btn-accent { background: var(--lk-accent); color: var(--lk-on-accent); }
    #ujian .soal-teks { font-size: 1.1rem; }
    #ujian .opsi-jawaban { font-size: 1rem; min-height: 48px; border-width: 1px; }
    #ujian .aksi-soal { display: grid; gap: .5rem; grid-template-columns: 1fr 1fr; grid-template-areas: "kiri kanan" "ragu ragu"; }
    #sebelumnya { grid-area: kiri; } #ragu { grid-area: ragu; } #selanjutnya { grid-area: kanan; }
    @media (min-width: 768px) {
        #ujian .aksi-soal { display: flex; justify-content: space-between; }
        #ujian summary { pointer-events: none; list-style: none; }
        #ujian summary .bi-chevron-down { display: none; }
    }
</style>
<div class="d-flex flex-column gap-3"
     id="panel-sesi-ujian"
     data-sisa-detik="{{ $infoWaktu['sisa_detik'] }}"
     data-waktu-url="{{ route('ujian.waktu', ['pendaftaran' => $pendaftaran, 'sesi' => $sesi]) }}">

    <div id="banner-koneksi" class="alert alert-warning d-none align-items-center gap-2 mb-0" role="status">
        <i class="bi bi-wifi-off flex-shrink-0" aria-hidden="true"></i>
        <span id="pesan-koneksi">Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.</span>
    </div>

    <div id="ujian" class="row g-4" data-csrf="{{ csrf_token() }}"
        data-log-url="{{ route('ujian.log', ['pendaftaran' => $pendaftaran, 'sesi' => $sesi]) }}">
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
                        @php
                            [$namaTipe, $warna, $petunjuk] = [
                                'pg' => ['Pilihan Ganda', 'primary', 'Pilih 1 jawaban benar'],
                                'pg_kompleks' => ['Pilihan Ganda Kompleks', 'warning', 'Pilih semua yang benar'],
                                'esai' => ['Esai Singkat', 'success', 'Tulis langkah atau jawabanmu'],
                            ][$tipe];
                        @endphp
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <span class="badge bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">Soal {{ $loop->iteration }} &bull; {{ $namaTipe }}</span>
                            <small class="text-secondary">{{ $petunjuk }}</small>
                        </div>
                        <div class="soal-teks rumus">{!! \App\Support\HtmlSoal::bersih($soal->isi) !!}</div>
                        @if ($soal->gambar)
                            <img src="{{ asset('storage/'.$soal->gambar) }}" alt="Gambar untuk soal {{ $loop->iteration }}" class="img-fluid rounded mb-3">
                        @endif

                        @if ($tipe === 'esai')
                            <textarea class="form-control" rows="5" maxlength="10000" aria-label="Jawabanmu">{{ $j?->isi }}</textarea>
                        @else
                            @foreach ($soal->opsi->sortBy('id')->values() as $opsi)
                                <label class="opsi-jawaban mb-2">
                                    <input type="{{ $tipe === 'pg' ? 'radio' : 'checkbox' }}" class="form-check-input"
                                           name="soal-{{ $soal->id }}" value="{{ $opsi->id }}" @checked(in_array($opsi->id, $dipilih))>
                                    <span class="rumus">{{ chr(65 + $loop->index) }}. {{ $opsi->isi }}</span>
                                </label>
                            @endforeach
                        @endif
                    </div>
                </section>
            @empty
                <div class="alert alert-info">Soal untuk kategori ini belum tersedia.</div>
            @endforelse

            <div class="card card-nav"><div class="card-body p-3 aksi-soal">
                <button type="button" class="btn btn-masuk" id="sebelumnya">&larr; Sebelumnya</button>
                <button type="button" class="btn btn-masuk" id="ragu" aria-pressed="false"><i class="bi bi-flag"></i> Ragu-ragu</button>
                <button type="button" class="btn btn-primary" id="selanjutnya">Selanjutnya &rarr;</button>
            </div></div>
        </div>

        <aside class="col-lg-4">
            <div class="card card-nav">
                <div class="card-body p-3 d-flex flex-column flex-md-row flex-lg-column gap-3 align-items-md-center align-items-lg-stretch">
                    <details class="flex-grow-1" open>
                        <summary class="d-flex justify-content-between align-items-center fw-bold text-navy mb-2">
                            <span>Navigasi Nomor Soal <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
                            <span class="badge bg-primary-subtle text-primary-emphasis" id="posisi"></span>
                        </summary>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            @foreach ($daftarSoal as $soal)
                                <button type="button" class="btn nomor">{{ $loop->iteration }}</button>
                            @endforeach
                        </div>
                        <div class="d-flex flex-wrap gap-2 small text-secondary">
                            <span><span class="badge text-bg-success" id="jml-dijawab">0</span> Dijawab</span>
                            <span><span class="badge text-bg-accent" id="jml-ragu">0</span> Ragu-ragu</span>
                            <span><span class="badge text-bg-light border" id="jml-belum">0</span> Belum</span>
                        </div>
                    </details>
                    {{-- Pengumpulan jawaban dikerjakan pada FR-30 --}}
                    <button type="button" class="btn btn-primary" id="selesai" disabled><i class="bi bi-check-circle"></i> Selesaikan Ujian</button>
                </div>
            </div>
        </aside>
    </div>

    <dialog id="konfirmasi" class="border-0 rounded-4 p-4 shadow" style="max-width: 26rem" aria-labelledby="judul-konfirmasi">
        <h2 class="h5" id="judul-konfirmasi">Kumpulkan jawaban?</h2>
        <p id="ringkasan" class="mb-2"></p>
        <p class="text-secondary small">Setelah dikumpulkan, jawaban tidak bisa diubah lagi.</p>
        <p id="gagal-kumpul" class="text-danger small" role="alert" hidden>Masih ada jawaban yang belum tersimpan. Periksa internet, lalu coba lagi.</p>
        <form method="POST" id="form-selesai" class="d-flex justify-content-end gap-2"
              action="{{ route('ujian.selesai', ['pendaftaran' => $pendaftaran, 'sesi' => $sesi]) }}">
            @csrf
            <button type="button" class="btn btn-masuk" id="batal">Periksa lagi</button>
            <button type="submit" class="btn btn-primary">Ya, kumpulkan</button>
        </form>
    </dialog>

    <div class="text-center">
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

    
    </div>
</div>
    @include('partials.rumus')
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

        return (jam ? [jam, menit, detik] : [menit, detik])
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

    if (window.matchMedia('(max-width: 767px)').matches) {
        document.querySelector('#ujian details').removeAttribute('open');
    }

    renderCountdown();
    setInterval(renderCountdown, 500);
    setInterval(sinkronkanWaktu, 30000);

    if (!navigator.onLine) {
        tampilkanKoneksi(true, 'Koneksi terputus. Sesi tetap aman di server dan waktu akan disinkronkan otomatis saat internet kembali.');
    }
})();
</script>
<script src="{{ asset('js/ujian.js') }}"></script>
<script src="{{ asset('js/audit.js') }}"></script>
@endpush