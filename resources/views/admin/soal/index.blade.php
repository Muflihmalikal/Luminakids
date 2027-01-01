@extends('layouts.admin')

@section('title', 'Bank Soal')
@section('page-title', 'Bank Soal & Rubrik Penilaian')
@section('page-subtitle', 'Kelola butir soal lomba, bobot poin, dan pedoman rubrik penilaian juri')

@section('page-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.soal.import') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3 bg-white">
            <i class="bi bi-upload me-1"></i> Import XLSX
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3 bg-white" data-switch-tab="tab-rubrik">
            <i class="bi bi-sliders me-1"></i> Atur Rubrik
        </button>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3" data-open-soal-form="create">
            <i class="bi bi-plus-lg me-1"></i> Tambah Soal
        </button>
    </div>
@endsection

@section('content')
    @php
        $nilaiTipe = fn ($s) => $s->tipe instanceof \BackedEnum ? $s->tipe->value : $s->tipe;
        $label = ['pg' => 'PG', 'pg_kompleks' => 'PGK', 'esai' => 'Esai'];
        $labelLengkap = ['pg' => 'Pilihan Ganda', 'pg_kompleks' => 'PG Kompleks', 'esai' => 'Esai'];
        $badgeStyle = [
            'pg' => 'background:#EEF2FF; color:#2563EB;',
            'pg_kompleks' => 'background:#FEF3C7; color:#B45309;',
            'esai' => 'background:#DCFCE7; color:#15803D;',
        ];
        $semua = $kategori->flatMap->soal;
        $totalSoal = $semua->count();
        $totalPoin = (float) $semua->sum('poin');
        $jmlPg = $semua->filter(fn ($s) => $nilaiTipe($s) === 'pg')->count();
        $jmlPgk = $semua->filter(fn ($s) => $nilaiTipe($s) === 'pg_kompleks')->count();
        $jmlEsai = $semua->filter(fn ($s) => $nilaiTipe($s) === 'esai')->count();

        $poinPg = (float) $semua->filter(fn ($s) => $nilaiTipe($s) === 'pg')->sum('poin');
        $poinPgk = (float) $semua->filter(fn ($s) => $nilaiTipe($s) === 'pg_kompleks')->sum('poin');
        $poinEsai = (float) $semua->filter(fn ($s) => $nilaiTipe($s) === 'esai')->sum('poin');
        $persen = fn ($n) => $totalPoin > 0 ? round(($n / $totalPoin) * 100) : 0;

        $grupFilter = $kategori->groupBy(fn ($k) => trim(explode(' ', explode('(', $k->nama)[0])[0]));
        $hasErrors = $errors->any();
        $oldTipe = old('tipe', 'pg');
        $oldKunci = old('kunci', []);
    @endphp

    <style>
        .bs-card { border: 1px solid #E5E7EB; border-radius: 16px; background: #fff; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .bs-stat-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
        .bs-tab-wrap { display: inline-flex; background: #F1F5F9; padding: 4px; border-radius: 12px; gap: 4px; }
        .bs-tab-btn { border: 0; background: transparent; color: #64748B; font-weight: 600; font-size: .875rem; padding: 8px 16px; border-radius: 9px; display: inline-flex; align-items: center; gap: 8px; }
        .bs-tab-btn.active { background: #fff; color: #1E3A8A; box-shadow: 0 1px 3px rgba(15, 23, 42, .08); }
        .bs-pill { border: 1px solid #E2E8F0; background: #fff; color: #334155; font-size: .825rem; font-weight: 600; padding: 6px 14px; border-radius: 999px; display: inline-flex; align-items: center; gap: 6px; transition: .15s; }
        .bs-pill .bs-count { background: #F1F5F9; color: #475569; font-size: .72rem; padding: 1px 7px; border-radius: 999px; }
        .bs-pill.active { background: #142B6F; border-color: #142B6F; color: #fff; }
        .bs-pill.active .bs-count { background: rgba(255,255,255,.22); color: #fff; }
        .bs-table thead th { font-size: .78rem; color: #64748B; font-weight: 600; border-bottom: 1px solid #E5E7EB; padding: 12px 16px; background: #F8FAFC; }
        .bs-table tbody td { padding: 14px 16px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; }
        .bs-badge-tipe { font-size: .72rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; display: inline-block; }
        .bs-status { font-size: .75rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; display: inline-flex; align-items: center; gap: 5px; }
        .bs-status.aktif { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
        .bs-status.nonaktif { background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
        .bs-soal-box { background: #F4F7FC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 14px 16px; }
        #editor-soal .ql-editor { min-height: 130px; }
        .ql-toolbar.ql-snow { border: 0; border-bottom: 1px solid #E2E8F0; background: #F8FAFC; }
        .ql-container.ql-snow { border: 0; }
    </style>

    {{-- Statistik Atas --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bs-card h-100 p-3 p-md-4 d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="small text-secondary mb-1">Total Bank Soal</div>
                    <div class="h3 fw-bold mb-1" style="color:#14213D;">{{ $totalSoal }} Soal</div>
                    <div class="text-secondary" style="font-size:.78rem;">{{ $jmlPg }} PG &bull; {{ $jmlPgk }} PG Kompleks &bull; {{ $jmlEsai }} Esai</div>
                </div>
                <span class="bs-stat-icon" style="background:#EEF2FF; color:#2563EB;">
                    <i class="bi bi-journal-bookmark"></i>
                </span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bs-card h-100 p-3 p-md-4 d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="small text-secondary mb-1">Paket Soal Siap Ujian</div>
                    <div class="h3 fw-bold mb-1" style="color:#14213D;">{{ $kategori->filter(fn ($k) => $k->soal->isNotEmpty())->count() }} Paket</div>
                    <div class="text-secondary" style="font-size:.78rem;">
                        <i class="bi bi-check-circle text-success me-1"></i>Dari {{ $kategori->count() }} kategori tersedia
                    </div>
                </div>
                <span class="bs-stat-icon" style="background:#ECFDF5; color:#059669;">
                    <i class="bi bi-folder-check"></i>
                </span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="bs-card h-100 p-3 p-md-4 d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="small text-secondary mb-1">Skala Bobot Rubrik</div>
                    <div class="h3 fw-bold mb-1" style="color:#14213D;">{{ $totalPoin }} Poin</div>
                    <div class="text-secondary" style="font-size:.78rem;">PG {{ $persen($poinPg) }}% &bull; PGK {{ $persen($poinPgk) }}% &bull; Esai {{ $persen($poinEsai) }}%</div>
                </div>
                <span class="bs-stat-icon" style="background:#FEF3C7; color:#D97706;">
                    <i class="bi bi-sliders"></i>
                </span>
            </div>
        </div>
    </div>

    {{-- Tab Switcher --}}
    <div class="mb-3">
        <div class="bs-tab-wrap" role="tablist">
            <button type="button" class="bs-tab-btn active" data-bs-tab="tab-daftar" role="tab" aria-selected="true">
                <i class="bi bi-table"></i> Daftar Bank Soal
            </button>
            <button type="button" class="bs-tab-btn" data-bs-tab="tab-rubrik" role="tab" aria-selected="false">
                <i class="bi bi-card-checklist"></i> Rubrik Penilaian
            </button>
        </div>
    </div>

    {{-- Tab 1: Daftar Bank Soal --}}
    <div id="tab-daftar" class="bs-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap gap-2" id="filter-kategori">
                <button type="button" class="bs-pill active" data-filter="all">
                    Semua Kategori <span class="bs-count">{{ $kategori->count() }}</span>
                </button>
                @foreach ($grupFilter as $namaGrup => $items)
                    <button type="button" class="bs-pill" data-filter="{{ strtolower($namaGrup) }}">
                        {{ $namaGrup }} <span class="bs-count">{{ $items->count() }}</span>
                    </button>
                @endforeach
            </div>

            <div class="position-relative" style="min-width: 240px;">
                <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size:.85rem;"></i>
                <input type="search" id="cari" class="form-control form-control-sm rounded-3 ps-5 py-2" placeholder="Cari kategori atau kelas..." aria-label="Cari kategori">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table bs-table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Kategori &amp; Paket Soal</th>
                        <th>Jumlah Soal</th>
                        <th>Komposisi Tipe</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kategori as $k)
                        @php
                            $kodeKat = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $k->nama), 0, 3)) . '-' . str_pad($k->kelas, 2, '0', STR_PAD_LEFT);
                        @endphp
                        <tr class="baris" data-nama="{{ strtolower($k->nama . ' kelas ' . $k->kelas) }}">
                            <td>
                                <div class="text-secondary fw-semibold" style="font-size:.7rem; letter-spacing:.03em;">KAT-{{ $kodeKat }}</div>
                                <div class="fw-bold" style="color:#14213D;">{{ $k->nama }} &mdash; Kelas {{ $k->kelas }}</div>
                            </td>
                            <td>
                                <div class="fw-bold" style="color:#14213D;">{{ $k->soal->count() }} Soal</div>
                                <div class="text-secondary" style="font-size:.75rem;">Durasi {{ $k->durasi }} Menit</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach ($label as $t => $nama)
                                        <span class="bs-badge-tipe" style="{{ $badgeStyle[$t] }}">
                                            {{ $k->soal->filter(fn ($s) => $nilaiTipe($s) === $t)->count() }} {{ $nama }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if ($k->is_aktif)
                                    <span class="bs-status aktif"><i class="bi bi-check-circle"></i> Aktif</span>
                                @else
                                    <span class="bs-status nonaktif"><i class="bi bi-pencil-square"></i> Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3 bg-white" data-bs-toggle="modal" data-bs-target="#detail-{{ $k->id }}">
                                    <i class="bi bi-eye me-1"></i> Detail Soal
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 2: Rubrik Penilaian --}}
    <div id="tab-rubrik" class="bs-card p-3 p-md-4 d-none">
        <h2 class="h6 fw-bold mb-1" style="color:#14213D;">Ringkasan Rubrik &amp; Bobot Esai</h2>
        <p class="small text-secondary mb-3">Pedoman penilaian otomatis dari setiap soal esai yang tersimpan.</p>

        @php $soalEsai = $semua->filter(fn ($s) => $nilaiTipe($s) === 'esai'); @endphp
        @forelse ($soalEsai as $s)
            @php
                $opsiEdit = $s->opsi->sortBy('id')->values();
                $payload = [
                    'action' => route('admin.soal.update', $s),
                    'kategori_id' => $s->kategori_id,
                    'tipe' => $nilaiTipe($s),
                    'poin' => (float) $s->poin,
                    'isi' => \App\Support\HtmlSoal::bersih($s->isi),
                    'rubrik' => $s->rubrik ?? '',
                    'gambar_url' => $s->gambar ? asset('storage/'.$s->gambar) : '',
                    'opsi' => $opsiEdit->pluck('isi')->values()->all(),
                    'kunci' => $opsiEdit->filter(fn ($o) => $o->benar)->keys()->values()->all(),
                ];
            @endphp
            <div class="bs-soal-box mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-bold" style="color:#14213D;">{{ $s->kategori->nama ?? '-' }} &bull; Poin Maks {{ (float) $s->poin }}</span>
                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0" data-open-soal-form="edit" data-soal='@json($payload)'>Ubah</button>
                </div>
                <div class="small text-secondary mb-1 rumus">{!! \App\Support\HtmlSoal::bersih($s->isi) !!}</div>
                <div class="small"><strong>Rubrik:</strong> {{ $s->rubrik ?: 'Belum ada rubrik.' }}</div>
            </div>
        @empty
            <p class="text-secondary text-center mb-0 py-4">Belum ada soal esai dengan rubrik penilaian.</p>
        @endforelse
    </div>

    {{-- Modal Pop-up Detail Soal --}}
    @foreach ($kategori as $k)
        @php
            $kodeKat = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $k->nama), 0, 3)) . '-' . str_pad($k->kelas, 2, '0', STR_PAD_LEFT);
        @endphp
        <div class="modal fade" id="detail-{{ $k->id }}" tabindex="-1" aria-labelledby="judul-{{ $k->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                    <div class="modal-header border-bottom-0 pb-2 px-4 pt-4">
                        <div>
                            <div class="text-secondary fw-semibold mb-1" style="font-size:.72rem; letter-spacing:.03em;">
                                KAT-{{ $kodeKat }} &bull; {{ $k->soal->count() }} SOAL
                            </div>
                            <h2 class="modal-title h5 fw-bold mb-0" id="judul-{{ $k->id }}" style="color:#14213D;">
                                {{ $k->nama }} &mdash; Kelas {{ $k->kelas }}
                            </h2>
                        </div>
                        <button type="button" class="btn-close bg-light rounded-circle p-2" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="px-4 pb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($label as $t => $nama)
                                <span class="bs-badge-tipe" style="{{ $badgeStyle[$t] }}">
                                    {{ $k->soal->filter(fn ($s) => $nilaiTipe($s) === $t)->count() }} {{ $nama }}
                                </span>
                            @endforeach
                        </div>
                        @if ($k->is_aktif)
                            <span class="bs-status aktif">Status: Aktif</span>
                        @else
                            <span class="bs-status nonaktif">Status: Nonaktif</span>
                        @endif
                    </div>

                    <div class="modal-body px-4 py-3">
                        @forelse ($k->soal as $s)
                            @php
                                $t = $nilaiTipe($s);
                                $opsiEdit = $s->opsi->sortBy('id')->values();
                                $payload = [
                                    'action' => route('admin.soal.update', $s),
                                    'kategori_id' => $s->kategori_id,
                                    'tipe' => $t,
                                    'poin' => (float) $s->poin,
                                    'isi' => \App\Support\HtmlSoal::bersih($s->isi),
                                    'rubrik' => $s->rubrik ?? '',
                                    'gambar_url' => $s->gambar ? asset('storage/'.$s->gambar) : '',
                                    'opsi' => $opsiEdit->pluck('isi')->values()->all(),
                                    'kunci' => $opsiEdit->filter(fn ($o) => $o->benar)->keys()->values()->all(),
                                ];
                            @endphp
                            <div class="bs-soal-box mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold" style="font-size:.74rem; color:#475569; letter-spacing:.02em;">
                                        SOAL-{{ $kodeKat }}-{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <span class="fw-semibold" style="font-size:.74rem; {{ $t === 'pg' ? 'color:#2563EB;' : ($t === 'pg_kompleks' ? 'color:#B45309;' : 'color:#15803D;') }}">
                                        {{ $labelLengkap[$t] }} &bull; {{ (float) $s->poin }} Poin
                                    </span>
                                </div>
                                <div class="rumus mb-2" style="color:#1E293B; font-size:.9rem;">{!! \App\Support\HtmlSoal::bersih($s->isi) !!}</div>
                                @if ($s->gambar)
                                    <img src="{{ asset('storage/'.$s->gambar) }}" alt="Gambar soal" class="img-thumbnail mb-2 rounded-3" style="max-width: 200px">
                                @endif
                                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-2 pt-2 border-top" style="border-color:#E2E8F0 !important;">
                                    <div class="small rumus text-secondary">
                                        @if ($t === 'esai')
                                            <strong class="text-dark">Rubrik:</strong> {{ $s->rubrik }}
                                        @else
                                            <strong class="text-dark">Kunci:</strong> {{ $opsiEdit->filter(fn ($o) => $o->benar)->pluck('isi')->implode(', ') }}
                                        @endif
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-1 px-2 bg-white" data-open-soal-form="edit" data-soal='@json($payload)'>Ubah</button>
                                        <form method="POST" action="{{ route('admin.soal.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Hapus soal ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm rounded-3 py-1 px-2 bg-white">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-secondary text-center mb-0 py-4">Belum ada soal di kategori ini.</p>
                        @endforelse
                    </div>

                    <div class="modal-footer border-top px-4 py-3 justify-content-between">
                        <button type="button" class="btn btn-outline-secondary rounded-3 px-3 bg-white" data-open-soal-form="create" data-kategori-id="{{ $k->id }}">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Soal ke Kategori
                        </button>
                        <button type="button" class="btn btn-primary rounded-3 px-4" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Modal Pop-up Tambah / Ubah Soal --}}
    <div class="modal fade" id="modal-soal-form" tabindex="-1" aria-labelledby="judul-modal-soal" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" enctype="multipart/form-data"
                  id="form-soal-modal"
                  action="{{ route('admin.soal.store') }}"
                  data-store-action="{{ route('admin.soal.store') }}"
                  class="modal-content border-0 shadow-lg"
                  style="border-radius: 18px;">
                @csrf
                <input type="hidden" name="_method" id="form-soal-method" value="PUT" disabled>

                <div class="modal-header border-bottom px-4 pt-4 pb-3">
                    <div>
                        <h2 class="modal-title h5 fw-bold mb-1" id="judul-modal-soal" style="color:#14213D;">Tambah Soal Baru</h2>
                        <p class="small text-secondary mb-0">Pilih kategori, tulis pertanyaan dengan editor kaya, dan tentukan kunci (rumus: $\frac{3}{4}$)</p>
                    </div>
                    <button type="button" class="btn-close bg-light rounded-circle p-2" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body px-4 py-3">
                    @if ($hasErrors)
                        <div class="alert alert-danger rounded-3">{{ $errors->first() }}</div>
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" style="color:#334155;" for="soal_kategori_id">Kategori Soal</label>
                            <select class="form-select rounded-3" id="soal_kategori_id" name="kategori_id" required>
                                @foreach ($kategori as $k)
                                    <option value="{{ $k->id }}" @selected(old('kategori_id') == $k->id)>
                                        {{ $k->nama }} &bull; Kelas {{ $k->kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" style="color:#334155;" for="soal_tipe">Tipe Soal</label>
                            <select class="form-select rounded-3" id="soal_tipe" name="tipe">
                                <option value="pg" @selected($oldTipe === 'pg')>Pilihan Ganda</option>
                                <option value="pg_kompleks" @selected($oldTipe === 'pg_kompleks')>PG Kompleks</option>
                                <option value="esai" @selected($oldTipe === 'esai')>Esai</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold" style="color:#334155;" for="soal_poin">Poin</label>
                            <input class="form-control rounded-3 text-center" type="number" step="0.5" min="0.5" id="soal_poin" name="poin" value="{{ old('poin', 5) }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" style="color:#334155;" for="soal_isi">Pertanyaan Soal</label>
                        <textarea id="soal_isi" name="isi" hidden>{{ \App\Support\HtmlSoal::bersih(old('isi')) }}</textarea>
                        <div class="rounded-3 overflow-hidden border" style="border-color:#CBD5E1 !important;">
                            <div id="editor-soal"></div>
                        </div>
                        <div id="pratinjau-soal" class="rumus border rounded-3 bg-light p-2 mt-2 small text-break" aria-live="polite"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" style="color:#334155;" for="soal_gambar">Gambar (opsional, maks. 2 MB)</label>
                        <input class="form-control rounded-3" type="file" id="soal_gambar" name="gambar" accept="image/png,image/jpeg,image/webp">
                        <img id="preview-gambar-lama" src="" alt="Gambar soal saat ini" class="img-thumbnail rounded-3 mt-2 d-none" style="max-width: 200px">
                    </div>

                    <fieldset id="bagian-pg" class="my-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <legend class="form-label small fw-semibold mb-0" style="color:#334155;">Opsi Jawaban</legend>
                            <span class="text-secondary" style="font-size:.75rem;">Centang kunci jawaban benar</span>
                        </div>
                        @for ($i = 0; $i < 5; $i++)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="form-check m-0 d-flex align-items-center justify-content-center" style="width: 30px;">
                                    <input class="form-check-input mt-0 kunci-modal" type="checkbox" name="kunci[]" value="{{ $i }}" aria-label="Kunci {{ chr(65 + $i) }}" @checked(in_array($i, $oldKunci))>
                                </div>
                                <input class="form-control rounded-3 opsi-modal" name="opsi[]" placeholder="Pilihan {{ chr(65 + $i) }}" aria-label="Pilihan {{ chr(65 + $i) }}" value="{{ old("opsi.$i") }}">
                            </div>
                        @endfor
                    </fieldset>

                    <div id="bagian-esai" class="my-3">
                        <label class="form-label small fw-semibold" style="color:#334155;" for="soal_rubrik">Rubrik Penilaian Esai</label>
                        <textarea class="form-control rounded-3" id="soal_rubrik" name="rubrik" rows="3" placeholder="Contoh: Rumus (+4), langkah hitung (+4), hasil akhir (+2)">{{ old('rubrik') }}</textarea>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light px-4 py-3 justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-4 bg-white" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">
                        <i class="bi bi-floppy me-1"></i> <span id="label-btn-simpan">Simpan ke Kategori</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.rumus')
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(() => {
    const cari = document.getElementById('cari');
    const pills = document.querySelectorAll('#filter-kategori .bs-pill');
    const rows = document.querySelectorAll('.baris');
    let activeFilter = 'all';

    const terapkanFilter = () => {
        const q = cari.value.trim().toLowerCase();
        rows.forEach((row) => {
            const nama = row.dataset.nama || '';
            const cocokGrup = activeFilter === 'all' || nama.includes(activeFilter);
            const cocokCari = nama.includes(q);
            row.hidden = !(cocokGrup && cocokCari);
        });
    };

    cari?.addEventListener('input', terapkanFilter);
    pills.forEach((pill) => pill.addEventListener('click', () => {
        pills.forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');
        activeFilter = pill.dataset.filter;
        terapkanFilter();
    }));

    const tabBtns = document.querySelectorAll('[data-bs-tab]');
    const showTab = (targetId) => {
        tabBtns.forEach((btn) => {
            const aktif = btn.dataset.bsTab === targetId;
            btn.classList.toggle('active', aktif);
            btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
        });
        document.getElementById('tab-daftar').classList.toggle('d-none', targetId !== 'tab-daftar');
        document.getElementById('tab-rubrik').classList.toggle('d-none', targetId !== 'tab-rubrik');
    };
    tabBtns.forEach((btn) => btn.addEventListener('click', () => showTab(btn.dataset.bsTab)));
    document.querySelectorAll('[data-switch-tab]').forEach((el) => el.addEventListener('click', () => showTab(el.dataset.switchTab)));

    const modalEl = document.getElementById('modal-soal-form');
    const modalForm = bootstrap.Modal.getOrCreateInstance(modalEl);
    const form = document.getElementById('form-soal-modal');
    const methodInput = document.getElementById('form-soal-method');
    const judulModal = document.getElementById('judul-modal-soal');
    const labelBtn = document.getElementById('label-btn-simpan');
    const kategoriSel = document.getElementById('soal_kategori_id');
    const tipeSel = document.getElementById('soal_tipe');
    const poinInput = document.getElementById('soal_poin');
    const isiInput = document.getElementById('soal_isi');
    const rubrikInput = document.getElementById('soal_rubrik');
    const gambarInput = document.getElementById('soal_gambar');
    const previewGambar = document.getElementById('preview-gambar-lama');
    const pratinjau = document.getElementById('pratinjau-soal');
    const kunciChecks = [...document.querySelectorAll('.kunci-modal')];
    const opsiInputs = [...document.querySelectorAll('.opsi-modal')];

    const editor = new Quill('#editor-soal', {
        theme: 'snow',
        formats: ['bold', 'italic', 'underline', 'strike', 'list', 'script'],
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ script: 'sub' }, { script: 'super' }],
                ['clean']
            ]
        },
    });

    const aturTipe = () => {
        const esai = tipeSel.value === 'esai';
        document.getElementById('bagian-pg').hidden = esai;
        document.getElementById('bagian-esai').hidden = !esai;
    };

    const sinkronEditor = () => {
        isiInput.value = editor.getSemanticHTML().replaceAll('&nbsp;', ' ');
        pratinjau.innerHTML = isiInput.value;
        window.tampilkanRumus?.(pratinjau);
    };

    editor.on('text-change', sinkronEditor);
    tipeSel.addEventListener('change', aturTipe);
    kunciChecks.forEach((k) => k.addEventListener('change', () => {
        if (tipeSel.value === 'pg' && k.checked) {
            kunciChecks.forEach((l) => { l.checked = l === k; });
        }
    }));

    modalEl.addEventListener('hidden.bs.modal', () => {
        gambarInput.value = '';
        previewGambar.src = '';
        previewGambar.classList.add('d-none');
    });

    const tutupModalAktifLaluBukaForm = () => {
        const openModal = document.querySelector('.modal.show:not(#modal-soal-form)');
        if (openModal) {
            const inst = bootstrap.Modal.getInstance(openModal);
            openModal.addEventListener('hidden.bs.modal', () => modalForm.show(), { once: true });
            inst?.hide();
        } else {
            modalForm.show();
        }
    };

    document.querySelectorAll('[data-open-soal-form]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.openSoalForm;
            gambarInput.value = '';

            if (mode === 'create') {
                form.action = form.dataset.storeAction;
                methodInput.disabled = true;
                judulModal.textContent = 'Tambah Soal Baru';
                labelBtn.textContent = 'Simpan ke Kategori';
                if (btn.dataset.kategoriId) kategoriSel.value = btn.dataset.kategoriId;
                tipeSel.value = 'pg';
                poinInput.value = 5;
                editor.setContents([]);
                isiInput.value = '';
                pratinjau.innerHTML = '';
                rubrikInput.value = '';
                previewGambar.src = '';
                previewGambar.classList.add('d-none');
                opsiInputs.forEach((i) => i.value = '');
                kunciChecks.forEach((c) => c.checked = false);
            } else {
                const data = JSON.parse(btn.dataset.soal);
                form.action = data.action;
                methodInput.disabled = false;
                judulModal.textContent = 'Ubah Soal';
                labelBtn.textContent = 'Simpan Perubahan';
                kategoriSel.value = data.kategori_id;
                tipeSel.value = data.tipe;
                poinInput.value = data.poin;
                editor.setContents([]);
                editor.clipboard.dangerouslyPasteHTML(data.isi || '');
                sinkronEditor();
                rubrikInput.value = data.rubrik || '';
                if (data.gambar_url) {
                    previewGambar.src = data.gambar_url;
                    previewGambar.classList.remove('d-none');
                } else {
                    previewGambar.src = '';
                    previewGambar.classList.add('d-none');
                }
                opsiInputs.forEach((inp, idx) => inp.value = data.opsi[idx] ?? '');
                kunciChecks.forEach((chk, idx) => chk.checked = (data.kunci || []).includes(idx));
            }

            aturTipe();
            tutupModalAktifLaluBukaForm();
        });
    });

    if (isiInput.value) {
        editor.clipboard.dangerouslyPasteHTML(isiInput.value);
        sinkronEditor();
    }
    aturTipe();
})();
</script>

@if ($hasErrors)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('modal-soal-form');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
</script>
@endif
@endpush