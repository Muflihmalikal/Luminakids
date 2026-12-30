<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai Lumina Kids</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e2a5a; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #c9d1ea; padding: 5px 7px; text-align: left; }
        th { background: #eef2ff; }
        .angka { text-align: right; }
    </style>
</head>
<body>
    <h1>Rekap Nilai &amp; Peringkat Lumina Kids</h1>
    <div>Kategori: {{ $namaKategori ?? 'Semua Kategori' }}</div>
    <div>Dicetak: {{ now()->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>

    <table>
        <thead>
            <tr><th>Peringkat</th><th>Nama</th><th>Sekolah</th><th>Kategori</th><th>Waktu</th><th class="angka">Skor</th></tr>
        </thead>
        <tbody>
            @forelse ($peserta as $s)
                <tr>
                    <td>{{ $s->peringkat }}</td>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->sekolah }}</td>
                    <td>{{ $s->kategori }}</td>
                    <td>{{ $s->selesai ? intdiv($s->detik, 60).' mnt '.($s->detik % 60).' dtk' : '-' }}</td>
                    <td class="angka">{{ number_format($s->nilai, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada nilai.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>