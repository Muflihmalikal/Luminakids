@extends('layouts.monitoring')

@section('title', 'Harga Paket')
@section('heading', 'Harga Paket & Kategori')
@section('subheading', 'Atur harga kategori, paket, dan diskon')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
@endphp

@if (session('success') || session('sukses'))
    <div class="alert alert-success rounded-3 mb-4" role="status">
        <i class="bi bi-check-circle me-1"></i>{{ session('success') ?? session('sukses') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger rounded-3 mb-4" role="alert">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<h2 class="h6 fw-bold mb-3">Paket Pendaftaran ({{ $paket->where('is_aktif', true)->count() }} aktif)</h2>

<div class="row g-3 mb-4">
    @foreach ($paket->concat([null]) as $p)
        @php
            $terpilih = $p ? collect($isiPaket->get($p->id, []))->map(fn ($id) => (int) $id)->all() : [];
            $subtotal = $kategori->whereIn('id', $terpilih)->sum(fn ($k) => (float) ($k->harga ?? $k->biaya ?? 0));
            $tipeDiskon = $p->tipe_diskon ?? 'nominal';
            $nilaiDiskon = (float) ($p->diskon ?? 0);
            $potongan = $tipeDiskon === 'persen'
                ? min($subtotal, $subtotal * (max(0.0, min(100.0, $nilaiDiskon)) / 100))
                : min($subtotal, max(0.0, $nilaiDiskon));
        @endphp
        <div class="col-md-6 col-xl-4">
            <form method="POST" class="card border-0 shadow-sm rounded-4 h-100"
                  action="{{ $p ? route('monitoring.paket.update', $p->id) : route('monitoring.paket.store') }}">
                @csrf
                @if ($p)
                    @method('PUT')
                @endif
                <div class="card-body d-flex flex-column gap-3">
                    <h3 class="h6 fw-bold mb-0">{{ $p->nama ?? 'Paket Baru' }}</h3>

                    <label class="small">Nama paket
                        <input name="nama" class="form-control" value="{{ $p->nama ?? '' }}" maxlength="120" required>
                    </label>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="small w-100">Tipe diskon
                                <select name="tipe_diskon" class="form-select">
                                    <option value="nominal" @selected($tipeDiskon === 'nominal')>Nominal (Rp)</option>
                                    <option value="persen" @selected($tipeDiskon === 'persen')>Persen (%)</option>
                                </select>
                            </label>
                        </div>
                        <div class="col-6">
                            <label class="small w-100">Diskon
                                <input type="number" name="diskon" class="form-control" min="0" step="0.01"
                                       value="{{ $nilaiDiskon }}" required>
                            </label>
                        </div>
                    </div>

                    <fieldset class="small">
                        <legend class="fs-6 small">Kategori dalam paket</legend>
                        @foreach ($kategori as $k)
                            <label class="form-check">
                                <input type="checkbox" class="form-check-input" name="kategori_ids[]"
                                       value="{{ $k->id }}" @checked(in_array((int) $k->id, $terpilih, true))>
                                <span class="form-check-label">{{ $k->nama }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    <input type="hidden" name="is_aktif" value="0">
                    <label class="form-check form-switch small">
                        <input type="checkbox" class="form-check-input" name="is_aktif" value="1"
                               @checked((bool) ($p->is_aktif ?? true))>
                        <span class="form-check-label">Paket aktif</span>
                    </label>

                    <div class="mt-auto">
                        @if ($p)
                            <div class="small text-secondary mb-2">
                                Harga setelah diskon: <strong>{{ $rupiah(max(0, $subtotal - $potongan)) }}</strong>
                            </div>
                        @endif
                        <button class="btn btn-primary w-100">{{ $p ? 'Simpan Paket' : 'Tambah Paket' }}</button>
                    </div>
                </div>
            </form>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <h2 class="h6 fw-bold mb-3">Harga Kategori Lomba</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Nama Kategori</th><th>Kelas</th><th>Status</th><th>Harga (Rp)</th></tr>
                </thead>
                <tbody>
                    @forelse ($kategori as $k)
                        @php $hargaSaatIni = (float) ($k->harga ?? $k->biaya ?? 0); @endphp
                        <tr>
                            <td class="fw-bold">{{ $k->nama }}</td>
                            <td>{{ $k->kelas }}</td>
                            <td>
                                @if ($k->is_aktif)
                                    <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary"><i class="bi bi-dash-circle me-1"></i>Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('monitoring.kategori.harga', $k->id) }}"
                                      class="input-group input-group-sm" style="min-width: 200px;">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="harga" class="form-control" min="0" step="500"
                                           value="{{ $hargaSaatIni }}" aria-label="Harga {{ $k->nama }}" required>
                                    <button class="btn btn-outline-primary">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection