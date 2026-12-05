<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { margin: 18px; color: #1f2937; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .meta { font-size: 10px; color: #6b7280; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 9.5px; }
        th { background: #f3eade; text-align: left; padding: 6px 8px; border: 1px solid #ddd0bb; }
        td { padding: 5px 8px; border: 1px solid #e6dcc9; }
        tr:nth-child(even) td { background: #fdfaf4; }
        .kaki { margin-top: 14px; font-size: 9px; color: #9ca3af; }
    </style>
</head>
<body>
    <h1>{{ $judul }}</h1>
    <p class="meta">
        Instalasi Gizi · Periode {{ $periode }} · {{ $bangsal }}<br>
        Dicetak {{ now()->translatedFormat('d F Y, H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                @foreach ($kolom as $k)
                    <th>{{ $k }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($baris as $b)
                <tr>
                    @foreach ($b as $sel)
                        <td>{{ $sel }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="kaki">{{ count($baris) }} baris · dihasilkan otomatis oleh GiziCare</p>
</body>
</html>
