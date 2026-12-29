@php
    $nilai = $maksimal > 0 ? round($total / $maksimal * 100) : 0;
    $logo = public_path('images/logo.png');
    $hariIni = now()->locale('id')->translatedFormat('d F Y');
    $kota = 'Malang';
    $ketua = '[NAMA KETUA PANITIA]';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Skor</title>
    <style>
        @page { margin: 36px 40px; }
        body { font-family: Helvetica, sans-serif; font-size: 12px; color: #14213D; }
        table { width: 100%; border-collapse: collapse; }
        .judul { font-size: 26px; font-weight: bold; color: #172A86; }
        .abu { color: #55607A; }
        .lencana { background: #F5C530; font-weight: bold; padding: 9px 12px; border-radius: 6px; }
        .kop td { padding-bottom: 14px; border-bottom: 3px solid #172A86; vertical-align: middle; }
        .identitas { margin-top: 18px; background: #F4F7FF; border: 1px solid #DCE3F2; }
        .identitas td { padding: 9px 12px; border-bottom: 1px solid #DCE3F2; }
        .identitas .l { color: #55607A; font-weight: bold; width: 18%; }
        .nilai { margin-top: 18px; background: #172A86; color: #fff; text-align: center; padding: 18px; }
        .angka { font-size: 40px; font-weight: bold; color: #F5C530; }
        .rincian { margin-top: 18px; }
        .rincian th, .rincian td { border: 1px solid #DCE3F2; padding: 9px 12px; text-align: left; }
        .rincian th { background: #EEF3FF; color: #172A86; }
        .bawah { margin-top: 30px; }
        .kaki { margin-top: 30px; border-top: 1px solid #DCE3F2; padding-top: 10px; font-size: 10px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 90px">
                @if (extension_loaded('gd') && is_file($logo))<img src="{{ $logo }}" width="70" alt="Logo">@endif
            </td>
            <td>
                <div class="judul">LUMINA KIDS</div>
                <div class="abu">Kompetisi Akademik Siswa SD Kelas 1&ndash;6 &bull; Laporan Hasil Resmi</div>
            </td>
            <td style="text-align: right"><span class="lencana">SERTIFIKAT SKOR A4</span></td>
        </tr>
    </table>

    <table class="identitas">
        <tr><td class="l">Nama Peserta</td><td>{{ $nama }}</td><td class="l">ID Peserta</td><td>LK-{{ sprintf('%02d-%04d', $peserta->kelas, $peserta->id) }}</td></tr>
        <tr><td class="l">Jenjang / Kelas</td><td>Kelas {{ $peserta->kelas }} SD</td><td class="l">Tanggal Ujian</td><td>{{ $tanggal }}</td></tr>
        <tr><td class="l">Asal Sekolah</td><td>{{ $peserta->sekolah }}</td><td class="l">Bidang Lomba</td><td>{{ $kategori->nama }}</td></tr>
    </table>

    <div class="nilai">
        <div>NILAI AKHIR PESERTA</div>
        <div class="angka">{{ $nilai }} / 100</div>
        <div>Skor {{ (float) $total }} dari {{ (float) $maksimal }} poin</div>
    </div>

    <table class="rincian">
        <tr><th>Tipe Soal</th><th>Jumlah Soal</th><th>Benar / Skor</th><th>Keterangan</th></tr>
        @foreach ($rincian->groupBy('tipe') as $tipe => $baris)
            <tr>
                <td>{{ $tipe }}</td>
                <td>{{ $baris->count() }} Soal</td>
                <td>
                    @if ($tipe === 'Esai') {{ (float) $baris->sum('skor') }} / {{ (float) $baris->sum('poin') }}
                    @else {{ $baris->where('skor', '>', 0)->count() }} / {{ $baris->count() }}
                    @endif
                </td>
                <td>{{ $baris->sum('poin') > 0 ? round($baris->sum('skor') / $baris->sum('poin') * 100) : 0 }}% poin diraih</td>
            </tr>
        @endforeach
    </table>

    <table class="bawah">
        <tr>
            <td style="width: 60%; vertical-align: top" class="abu">
                <strong>Catatan Panitia:</strong><br>
                Dokumen ini dihasilkan secara otomatis oleh sistem Lumina Kids sebagai laporan hasil kompetisi akademik tingkat SD.
            </td>
            <td style="text-align: center">
                {{ $kota }}, {{ $hariIni }}<br><strong>Ketua Panitia Lumina Kids</strong>
                <br><br><br><br><u>{{ $ketua }}</u>
            </td>
        </tr>
    </table>

    <div class="kaki abu">Lumina Kids &bull; Website Ujian Lomba Akademik SD &bull; Dokumen ID: PDF-LK-{{ now()->year }}-{{ sprintf('%02d%04d', $kategori->id, $peserta->id) }}</div>
</body>
</html>