@extends('layouts.app')

@section('title', 'Pilih Lomba & Paket Belajar - Lumina Kids')

@section('content')
<section class="py-4 py-md-5 mx-auto" style="max-width: 1140px;">
    <div class="card border rounded-4 shadow-sm overflow-hidden" style="border-color: #DCE3F2;">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h1 class="h2 fw-bold mb-1" style="color: #14213D;">Pilih Lomba & Paket Belajar</h1>
                    <p class="mb-0" style="color: #55607A;">
                        Peserta: <strong>{{ $user->name ?? auth()->user()->name ?? 'Peserta' }}</strong>
                    </p>
                </div>
                <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2 rounded-pill">
                    Langkah 2 dari 3
                </span>
            </div>

            {{-- TAMBAHAN: ALERT ERROR VALIDASI / DUPLIKAT --}}
            @if ($errors->any())
            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                <div class="fw-semibold mb-1">Pendaftaran belum dapat diproses:</div>
                @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif

            @php
            $kategoriTerpilihAktif = old('kategori_ids', (array) $kategoriTerpilih);
            $bentrokAktif = session('bentrok_jadwal', $bentrokJadwal ?? []);
            $punyaErrorKategori = $errors->has('kategori_ids.0')
                || $errors->has('kategori_ids.*')
                || $errors->has('jadwal')
                || ! empty($bentrokAktif);
            @endphp

            <form method="POST" action="{{ route('pendaftaran.paket.store') }}" id="form-paket-lomba">
                @csrf
                <input type="hidden" name="paket" id="input-paket" value="{{ old('paket', $paketTerpilih) }}">

                {{-- 1. PILIH PAKET DULU --}}
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0" style="color: #14213D;">1. Pilih Paket Pendaftaran</h2>
                    <span class="small" style="color: #55607A;">Pilih paket dulu untuk membuka pilihan kategori</span>
                </div>

                <div class="row g-4">
                    @foreach ($paketList as $paket)
                    @php
                    $btnClass = match ($paket['kode']) {
                    'juara' => 'btn-primary',
                    'lengkap' => 'btn-warning',
                    default => 'btn-outline-secondary',
                    };
                    @endphp
                    <div class="col-12 col-md-4">
                        <div
                            class="card h-100 rounded-4 p-4 lk-paket-card {{ $paket['unggulan'] ? 'border-primary border-2 shadow-sm' : 'border' }}"
                            data-kode="{{ $paket['kode'] }}"
                            data-maks="{{ $paket['jumlah_kategori'] }}"
                            data-nama="{{ $paket['nama'] }}"
                            style="border-color: #DCE3F2; transition: all .2s ease;">
                            @if (!empty($paket['diskon_label']))
                            <span
                                class="badge align-self-start mb-2 px-3 py-2 fw-semibold"
                                style="background-color: #FFF1C2; color: #6B4E00;">
                                Paling Populer • {{ $paket['diskon_label'] }}
                            </span>
                            @endif

                            <h3 class="h5 fw-bold mb-1" style="color: #14213D;">{{ $paket['nama'] }}</h3>
                            <p class="small mb-3" style="color: #55607A;">{{ $paket['subjudul'] }}</p>

                            <div class="h4 fw-bold mb-3" style="color: #14213D;">{{ $paket['harga_label'] }}</div>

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
                                class="btn w-100 fw-semibold d-inline-flex align-items-center justify-content-center btn-pilih-paket {{ $btnClass }}"
                                style="min-height: 44px;"
                                data-kode="{{ $paket['kode'] }}"
                                data-maks="{{ $paket['jumlah_kategori'] }}"
                                data-nama="{{ $paket['nama'] }}">
                                Pilih {{ explode(' (', $paket['nama'])[0] }}
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- 2. KATEGORI (HIDDEN DULU, MUNCUL SETELAH PILIH PAKET ATAU ADA ERROR / BENTROK) --}}
                <div
                    id="section-kategori"
                    class="mt-5 pt-4 border-top {{ $punyaErrorKategori ? '' : 'd-none' }}"
                    data-force-open="{{ $punyaErrorKategori ? '1' : '0' }}">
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
                                style="border-color: #DCE3F2; cursor: pointer; min-height: 44px;">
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
                                        @checked(in_array($item->id, $kategoriTerpilihAktif))
                                    >
                                </div>
                            </label>
                        </div>
                        @endforeach
                    </div>

                    {{-- PERINGATAN JADWAL BENTROK SEBELUM LANJUT KE PEMBAYARAN --}}
                    @if (! empty($bentrokAktif))
                    <div class="alert alert-warning border-warning rounded-3 mb-4" role="alert" id="alert-bentrok-jadwal">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold mb-1">Peringatan Jadwal Lomba Bentrok</div>
                                <p class="small mb-2">Kategori berikut memiliki waktu pelaksanaan yang saling bertabrakan:</p>
                                <ul class="small mb-2 ps-3">
                                    @foreach ($bentrokAktif as $pair)
                                    <li>
                                        <strong>{{ $pair['kategori_a'] }}</strong> ({{ $pair['rentang_a'] }})
                                        bentrok dengan
                                        <strong>{{ $pair['kategori_b'] }}</strong> ({{ $pair['rentang_b'] }})
                                    </li>
                                    @endforeach
                                </ul>
                                <div class="form-check mt-2">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        value="1"
                                        id="konfirmasi_bentrok"
                                        name="konfirmasi_bentrok"
                                        @checked(old('konfirmasi_bentrok'))
                                    >
                                    <label class="form-check-label small" for="konfirmasi_bentrok">
                                        Saya memahami jadwal bentrok ini dan tetap ingin melanjutkan.
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="d-flex justify-content-end">
                        <button
                            type="submit"
                            id="btn-lanjut"
                            class="btn btn-primary fw-semibold px-4 d-inline-flex align-items-center justify-content-center"
                            style="min-height: 44px;"
                            disabled>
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
        const forceOpen = sectionKategori.dataset.forceOpen === '1';
        const infoKuota = document.getElementById('info-kuota');
        const badgeKuota = document.getElementById('badge-kuota');
        const btnLanjut = document.getElementById('btn-lanjut');
        const checkboxes = Array.from(document.querySelectorAll('.checkbox-kategori'));
        const paketButtons = Array.from(document.querySelectorAll('.btn-pilih-paket'));
        const paketCards = Array.from(document.querySelectorAll('.lk-paket-card'));

        let maksKategori = 0;

        function updateStatusKategori() {
            const terpilih = checkboxes.filter(cb => cb.checked).length;
            badgeKuota.textContent = maksKategori > 0 ?
                `${terpilih} / ${maksKategori} kategori dipilih` :
                `${terpilih} dipilih`;

            checkboxes.forEach(cb => {
                const label = cb.closest('.lk-kategori-item');
                if (maksKategori > 0 && terpilih >= maksKategori && !cb.checked) {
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

            btnLanjut.disabled = maksKategori === 0 || terpilih !== maksKategori;
        }

        function pilihPaket(kode, maks, nama, autoScroll = true, preserveChecked = false) {
            inputPaket.value = kode;
            maksKategori = parseInt(maks, 10) || 0;

            paketCards.forEach(card => {
                const aktif = card.dataset.kode === kode;
                card.classList.toggle('border-primary', aktif);
                card.classList.toggle('border-2', aktif);
                card.classList.toggle('shadow', aktif);
            });

            if (!preserveChecked) {
                checkboxes.forEach(cb => {
                    cb.checked = false;
                    cb.disabled = false;
                });

                if (maksKategori > 0 && maksKategori === checkboxes.length) {
                    checkboxes.forEach(cb => cb.checked = true);
                }
            }

            infoKuota.textContent = `Anda memilih ${nama}. Silakan pilih tepat ${maksKategori} kategori lomba.`;
            sectionKategori.classList.remove('d-none');
            updateStatusKategori();

            if (autoScroll) {
                sectionKategori.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            }
        }

        paketButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                pilihPaket(btn.dataset.kode, btn.dataset.maks, btn.dataset.nama, true, false);
            });
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateStatusKategori);
        });

        if (inputPaket.value) {
            const cardAwal = paketCards.find(c => c.dataset.kode === inputPaket.value);
            if (cardAwal) {
                const adaCheckedLama = checkboxes.some(cb => cb.checked);
                pilihPaket(cardAwal.dataset.kode, cardAwal.dataset.maks, cardAwal.dataset.nama, false, adaCheckedLama || forceOpen);
            }
        } else if (forceOpen) {
            sectionKategori.classList.remove('d-none');
            updateStatusKategori();
        }
    });
</script>
@endsection