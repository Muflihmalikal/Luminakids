<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Informasi Ujian Lumina Kids</title>
</head>
<body>
    <p>Yth. Orang Tua / Wali dari <strong>{{ $namaPeserta }}</strong> ({{ $kodePeserta }}),</p>

    <p>Pembayaran telah terkonfirmasi lunas. Berikut informasi token, jadwal, dan tautan grup WhatsApp resmi ujian:</p>

    <ul>
        @foreach ($itemsLomba as $item)
            <li>
                <strong>{{ $item['bidang'] }}</strong><br>
                Token: <code>{{ $item['token'] }}</code><br>
                Jadwal: {{ $item['jadwal'] }}
            </li>
        @endforeach
    </ul>

    @if ($grupWaUrl)
        <p>
            Grup WhatsApp Resmi:
            <a href="{{ $grupWaUrl }}">{{ $grupWaUrl }}</a>
        </p>
    @endif
</body>
</html>