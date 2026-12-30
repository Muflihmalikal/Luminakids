@extends('layouts.monitoring')

@section('title', 'Harga Paket')
@section('heading', 'Harga Paket & Kategori')
@section('subheading', 'Atur harga kategori, paket, dan diskon')

@section('content')
@php
    $rupiah = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

<h2 class="h6 fw-bold mb-3">Paket Pendaftaran ({{ $paket->where('is_aktif', true)->count() }} aktif)</h2>

<div class="row g-3 mb-4">
    @foreach ($paket->concat([null]) as $p)
        @php
            $terpilih = $p ? $isiPaket->get($p->id, []) : [];
            $subtotal = $kategori->whereIn('id', $terpilih)->sum('biaya');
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
                        <input name="nama" class="form-control" value="{{ $p->nama ?? '' }}" maxlength="255" required>
                    </label>

                    <label class="small">Diskon (Rp)
                        <input type="number" name="diskon" class="form-control" min="0"
                               value="{{ (int) ($p->diskon ?? 0) }}" required>
                    </label>

                    <fieldset class="small">
                        <legend class="fs-6 small">Kategori dalam paket</legend>
                        @foreach ($kategori as $k)
                            <label class="form-check">
                                <input type="checkbox" class="form-check-input" name="kategori[]"
                                       value="{{ $k->id }}" @checked(in_array($k->id, $terpilih))>
                                <span class="form-check-label">{{ $k->nama }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    <label class="form-check form-switch small">
                        <input type="checkbox" class="form-check-input" name="is_aktif" value="1"
                               @checked($p->is_aktif ?? true)>
                        <span class="form-check-label">Paket aktif</span>
                    </label>

                    <div class="mt-auto">
                        @if ($p)
                            <div class="small text-secondary mb-2">
                                Harga setelah diskon: <strong>{{ $rupiah(max(0, $subtotal - $p->diskon)) }}</strong>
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
                    <tr><th>Nama Kategori</th><th>Kelas</th><th>Status</th><th>Biaya (Rp)</th></tr>
                </thead>
                <tbody>
                    @forelse ($kategori as $k)
                        <tr>
                            <td class="fw-bold">{{ $k->nama }}</td>
                            <td>{{ $k->kelas }}</td>
                            <td>{{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}</td>
                            <td>
                                <form method="POST" action="{{ route('monitoring.kategori.harga', $k->id) }}"
                                      class="input-group input-group-sm" style="min-width: 200px;">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="biaya" class="form-control" min="0"
                                           value="{{ (int) $k->biaya }}" aria-label="Biaya {{ $k->nama }}" required>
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