@extends('layouts.admin')

@section('title', $soal->exists ? 'Ubah Soal' : 'Tambah Soal')
@section('page-title', $soal->exists ? 'Ubah Soal' : 'Tambah Soal')
@section('page-subtitle', 'Tulis rumus di antara tanda dolar, contoh: $\frac{3}{4}$')

@section('content')
    @php
        $tipe = old('tipe', $soal->tipe instanceof \BackedEnum ? $soal->tipe->value : ($soal->tipe ?? 'pg'));
        $opsiLama = $soal->exists ? $soal->opsi->sortBy('id')->values() : collect();
        $kunci = old('kunci', $opsiLama->filter(fn ($o) => $o->benar)->keys()->all());
    @endphp

    <form method="POST" enctype="multipart/form-data" class="card card-body p-4"
          action="{{ $soal->exists ? route('admin.soal.update', $soal) : route('admin.soal.store') }}">
        @csrf
        @if ($soal->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-md-5">
                <label class="form-label" for="kategori_id">Kategori</label>
                <select class="form-select" id="kategori_id" name="kategori_id" required>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected(old('kategori_id', $soal->kategori_id) == $k->id)>{{ $k->nama }} (Kelas {{ $k->kelas }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tipe">Tipe soal</label>
                <select class="form-select" id="tipe" name="tipe">
                    <option value="pg" @selected($tipe === 'pg')>Pilihan ganda</option>
                    <option value="pg_kompleks" @selected($tipe === 'pg_kompleks')>Pilihan ganda kompleks</option>
                    <option value="esai" @selected($tipe === 'esai')>Esai</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="poin">Poin</label>
                <input class="form-control" type="number" step="0.5" min="0.5" id="poin" name="poin" value="{{ old('poin', (float) ($soal->poin ?? 5)) }}" required>
            </div>
        </div>

        <label class="form-label" for="isi">Pertanyaan</label>
        <textarea id="isi" name="isi" hidden>{{ \App\Support\HtmlSoal::bersih(old('isi', $soal->isi)) }}</textarea>
        <div><div id="editor" style="min-height: 140px"></div></div>
        <div id="pratinjau" class="rumus border rounded p-2 my-2 text-break" aria-live="polite"></div>

        <label class="form-label" for="gambar">Gambar (opsional, maks. 2 MB)</label>
        <input class="form-control mb-2" type="file" id="gambar" name="gambar" accept="image/png,image/jpeg,image/webp">
        @if ($soal->gambar)
            <img src="{{ asset('storage/'.$soal->gambar) }}" alt="Gambar soal saat ini" class="img-thumbnail mb-3" style="max-width: 240px">
        @endif

        <fieldset id="bagian-pg" class="my-3">
            <legend class="form-label fs-6">Pilihan jawaban, centang yang benar</legend>
            @for ($i = 0; $i < 5; $i++)
                <div class="input-group mb-2">
                    <span class="input-group-text">
                        <input class="form-check-input mt-0 kunci" type="checkbox" name="kunci[]" value="{{ $i }}" aria-label="Kunci {{ chr(65 + $i) }}" @checked(in_array($i, $kunci))>
                        <span class="ms-2">{{ chr(65 + $i) }}</span>
                    </span>
                    <input class="form-control" name="opsi[]" aria-label="Pilihan {{ chr(65 + $i) }}" value="{{ old("opsi.$i", $opsiLama[$i]->isi ?? '') }}">
                </div>
            @endfor
        </fieldset>

        <div id="bagian-esai" class="my-3">
            <label class="form-label" for="rubrik">Rubrik penilaian esai</label>
            <textarea class="form-control" id="rubrik" name="rubrik" rows="4">{{ old('rubrik', $soal->rubrik) }}</textarea>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.soal.index') }}" class="btn btn-masuk">Batal</a>
        </div>
    </form>
    @include('partials.rumus')
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(() => {
    const editor = new Quill('#editor', {
        theme: 'snow',
        formats: ['bold', 'italic', 'underline', 'strike', 'list', 'script'],
        modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], [{ script: 'sub' }, { script: 'super' }], ['clean']] },
    });
    const tipe = document.getElementById('tipe');
    const kunci = [...document.querySelectorAll('.kunci')];
    const atur = () => {
        const esai = tipe.value === 'esai';
        document.getElementById('bagian-pg').hidden = esai;
        document.getElementById('bagian-esai').hidden = !esai;
    };
    tipe.addEventListener('change', atur);
    // PG biasa hanya boleh satu kunci
    kunci.forEach((k) => k.addEventListener('change', () => {
        if (tipe.value === 'pg' && k.checked) kunci.forEach((l) => { l.checked = l === k; });
    }));
    const isi = document.getElementById('isi');
    editor.clipboard.dangerouslyPasteHTML(isi.value);
    const lihat = () => {
        isi.value = editor.getSemanticHTML().replaceAll('&nbsp;', ' ');
        const el = document.getElementById('pratinjau');
        el.innerHTML = isi.value;
        window.tampilkanRumus?.(el);
    };
    editor.on('text-change', lihat);
    atur();
    window.addEventListener('load', lihat);
})();
</script>
@endpush