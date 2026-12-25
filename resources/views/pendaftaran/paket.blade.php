@extends('layouts.app')

@section('title', 'Pilih Lomba & Paket Belajar - Lumina Kids')

@section('content')
<section class="py-4 py-md-5 mx-auto" style="max-width: 1140px;">
    <div class="card border rounded-4 shadow-sm overflow-hidden" style="border-color: #DCE3F2;">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <a
                        href="{{ url('/') }}"
                        class="lk-back-link d-inline-flex align-items-center gap-2 mb-2 text-nowrap"
                        style="min-height: 44px;"
                    >
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </a>
                    <h1 class="h2 fw-bold mb-1" style="color: #14213D;">Pilih Lomba & Paket Belajar</h1>
                    <p class="mb-0" style="color: #55607A;">
                        Peserta: <strong>{{ auth()->user()->name ?? 'Peserta' }}</strong>
                    </p>
                </div>
                <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2 rounded-pill">
                    Langkah 2 dari 3
                </span>
            </div>

            @php
                $paketList = [
                    [
                        'kode' => 'mandiri',
                        'nama' => 'Paket Mandiri',
                        'subjudul' => 'Untuk 1 kategori lomba pilihan.',
                        'harga' => 'Rp 50.000',
                        'maks' => 1,
                        'unggulan' => false,
                        'btn' => 'btn-outline-secondary',
                        'fitur' => ['Akses ujian online 1 kategori', 'Laporan skor PDF resmi', 'E-Sertifikat peserta'],
                    ],
                    [
                        'kode' => 'juara',
                        'nama' => 'Paket Juara (2 Kategori)',
                        'subjudul' => 'Kombinasi 2 kategori lomba bebas.',
                        'harga' => 'Rp 85.000',
                        'badge' => 'Paling Populer • Hemat Rp 15.000',
                        'maks' => 2,
                        'unggulan' => true,
                        'btn' => 'btn-primary',
                        'fitur' => ['Akses ujian 2 kategori lomba', 'Simulasi latihan soal', 'Laporan skor PDF & E-Sertifikat'],
                    ],
                    [
                        'kode' => 'lengkap',
                        'nama' => 'Paket Lengkap (3 Kategori)',
                        'subjudul' => 'Ikuti semua kategori dengan bimbingan tryout.',
                        'harga' => 'Rp 120.000',
                        'maks' => 3,
                        'unggulan' => false,
                        'btn' => 'btn-warning',
                        'fitur' => ['Semua 3 kategori lomba', 'Pembahasan soal & tryout', 'Laporan skor PDF & E-Sertifikat'],
                    ],
                ];
            @endphp

            <form method="POST" action="{{ url()->current() }}" id="form-paket-lomba">
                @csrf
                <input type="hidden" name="paket" id="input-paket" value="{{ request('paket', old('paket', '')) }}">

                {{-- 1. PILIH PAKET DULU --}}
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0" style="color: #14213D;">1. Pilih Paket Pendaftaran</h2>
                    <span class="small" style="color: #55607A;">Pilih paket dulu untuk membuka pilihan kategori</span>
                </div>

                <div class="row g-4">
                    @foreach ($paketList as $paket)
                        <div class="col-12 col-md-4">
                            <div
                                class="card h-100 rounded-4 p-4 lk-paket-card {{ $paket['unggulan'] ? 'border-primary border-2 shadow-sm' : 'border' }}"
                                data-kode="{{ $paket['kode'] }}"
                                data-maks="{{ $paket['maks'] }}"
                                data-nama="{{ $paket['nama'] }}"
                                style="border-color: #DCE3F2; transition: all .2s ease;"
                            >
                                @if (!empty($paket['badge']))
                                    <span
                                        class="badge align-self-start mb-2 px-3 py-2 fw-semibold"
                                        style="background-color: #FFF1C2; color: #6B4E00;"
                                    >
                                        {{ $paket['badge'] }}
                                    </span>
                                @endif

                                <h3 class="h5 fw-bold mb-1" style="color: #14213D;">{{ $paket['nama'] }}</h3>
                                <p class="small mb-3" style="color: #55607A;">{{ $paket['subjudul'] }}</p>

                                <div class="h4 fw-bold mb-3" style="color: #14213D;">{{ $paket['harga'] }}</div>

                                <ul class="list-unstyled small mb-4 flex-grow-1" style="color: #55607A;">
                                    @foreach ($paket['fitur'] as $fitur)
                                        <li class="mb-2 d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill flex-shrink-0" style="color: #17794F;" aria-hidden="true"></i>
                                            <span>{{ $fitur }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <button
                                    type="button"
                                    class="btn w-100 fw-semibold d-inline-flex align-items-center justify-content-center btn-pilih-paket {{ $paket['btn'] }}"
                                    style="min-height: 44px;"
                                    data-kode="{{ $paket['kode'] }}"
                                    data-maks="{{ $paket['maks'] }}"
                                    data-nama="{{ $paket['nama'] }}"
                                >
                                    Pilih {{ explode(' (', $paket['nama'])[0] }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- 2. KATEGORI (HIDDEN DULU, MUNCUL SETELAH PILIH PAKET) --}}
                <div id="section-kategori" class="mt-5 pt-4 border-top d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1" style="color: #14213D;">2. Pilih Kategori Lomba</h2>
                            <p class="small mb-0" id="info-kuota" style="color: #55607A;"></p>
                        </div>
                        <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2" id="badge-kuota">
                            0 dipilih
                        </span>
                    </div>

                    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
                        @foreach ($kategori as $item)
                            @php
                                $jadwal = match (true) {
                                    $item->mulai && $item->selesai => $item->mulai->translatedFormat('d M Y H:i') . ' – ' . $item->selesai->format('H:i') . ' WIB',
                                    (bool) $item->mulai => $item->mulai->translatedFormat('d M Y H:i') . ' WIB',
                                    default => null,
                                };
                            @endphp
                            <div class="col">
                                <label
                                    for="kategori-{{ $item->id }}"
                                    class="card h-100 rounded-4 border p-3 lk-kategori-item w-100"
                                    style="border-color: #DCE3F2; cursor: pointer; min-height: 44px;"
                                >
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold" style="color: #14213D;">{{ $item->nama }}</div>
                                            @if ($jadwal)
                                                <div class="small text-secondary mt-1">{{ $jadwal }}</div>
                                            @endif
                                        </div>
                                        <input
                                            class="form-check-input mt-1 flex-shrink-0 checkbox-kategori"
                                            type="checkbox"
                                            name="kategori_ids[]"
                                            value="{{ $item->id }}"
                                            id="kategori-{{ $item->id }}"
                                            style="width: 1.25rem; height: 1.25rem;"
                                        >
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-end">
                        <button
                            type="submit"
                            id="btn-lanjut"
                            class="btn btn-primary fw-semibold px-4 d-inline-flex align-items-center justify-content-center"
                            style="min-height: 44px;"
                            disabled
                        >
                            Lanjutkan Pendaftaran
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputPaket = document.getElementById('input-paket');
    const sectionKategori = document.getElementById('section-kategori');
    const infoKuota = document.getElementById('info-kuota');
    const badgeKuota = document.getElementById('badge-kuota');
    const btnLanjut = document.getElementById('btn-lanjut');
    const checkboxes = Array.from(document.querySelectorAll('.checkbox-kategori'));
    const paketButtons = Array.from(document.querySelectorAll('.btn-pilih-paket'));
    const paketCards = Array.from(document.querySelectorAll('.lk-paket-card'));

    let maksKategori = 0;

    function updateStatusKategori() {
        const terpilih = checkboxes.filter(cb => cb.checked).length;
        badgeKuota.textContent = `${terpilih} / ${maksKategori} kategori dipilih`;

        checkboxes.forEach(cb => {
            const label = cb.closest('.lk-kategori-item');
            if (terpilih >= maksKategori && !cb.checked) {
                cb.disabled = true;
                label.classList.add('opacity-50');
                label.style.cursor = 'not-allowed';
            } else {
                cb.disabled = false;
                label.classList.remove('opacity-50');
                label.style.cursor = 'pointer';
            }
            label.classList.toggle('border-primary', cb.checked);
            label.classList.toggle('bg-primary-subtle', cb.checked);
        });

        btnLanjut.disabled = terpilih !== maksKategori;
    }

    function pilihPaket(kode, maks, nama, autoScroll = true) {
        inputPaket.value = kode;
        maksKategori = parseInt(maks, 10);

        paketCards.forEach(card => {
            const aktif = card.dataset.kode === kode;
            card.classList.toggle('border-primary', aktif);
            card.classList.toggle('border-2', aktif);
            card.classList.toggle('shadow', aktif);
        });

        checkboxes.forEach(cb => {
            cb.checked = false;
            cb.disabled = false;
        });

        if (maksKategori === checkboxes.length) {
            checkboxes.forEach(cb => cb.checked = true);
        }

        infoKuota.textContent = `Anda memilih ${nama}. Silakan pilih tepat ${maksKategori} kategori lomba.`;
        sectionKategori.classList.remove('d-none');
        updateStatusKategori();

        if (autoScroll) {
            sectionKategori.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    paketButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            pilihPaket(btn.dataset.kode, btn.dataset.maks, btn.dataset.nama, true);
        });
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateStatusKategori);
    });

    if (inputPaket.value) {
        const btnAwal = paketButtons.find(b => b.dataset.kode === inputPaket.value);
        if (btnAwal) {
            pilihPaket(btnAwal.dataset.kode, btnAwal.dataset.maks, btnAwal.dataset.nama, false);
        }
    }
});
</script>
@endsection
