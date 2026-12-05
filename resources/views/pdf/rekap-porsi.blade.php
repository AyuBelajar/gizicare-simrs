<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Porsi</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
        h1 { font-size: 14pt; margin: 0 0 2px; }
        h2 { font-size: 11pt; margin: 14px 0 4px; }
        .meta { font-size: 9pt; color: #555; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th { background: #f3eade; text-align: left; padding: 4px 6px; border: 1px solid #ccc; }
        td { padding: 4px 6px; border: 1px solid #ddd; vertical-align: top; }
        .r { text-align: right; }
        .b { font-weight: bold; }
        .kecil { font-size: 8pt; color: #555; }
        .merah { color: #b00020; font-weight: bold; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>Rekap Porsi Dapur</h1>
    <div class="meta">
        {{ $tanggalTeks }} · {{ $namaWaktu }} ({{ $jamWaktu }}) · Siklus menu hari ke-{{ $hariKe }}<br>
        Total {{ $totalPorsi }} porsi @if ($totalGanti) · <span class="merah">{{ $totalGanti }} baki perlu lauk pengganti</span> @endif
    </div>

    <h2>Total produksi</h2>
    <table>
        <thead>
            <tr><th>Jenis diet</th><th>Bentuk</th><th>Menu</th><th class="r">Porsi</th><th>Lauk pengganti</th></tr>
        </thead>
        <tbody>
            @foreach ($produksi as $r)
                <tr>
                    <td><span class="b">{{ $r['kode_diet'] }}</span> {{ $r['diet'] }}</td>
                    <td>{{ $r['bentuk'] }}</td>
                    <td class="kecil">{{ $r['menu'] ?? '-' }}</td>
                    <td class="r b">{{ $r['porsi'] }}</td>
                    <td class="kecil">{{ $r['ganti'] ? $r['pasien_ganti'] : '-' }}</td>
                </tr>
            @endforeach
            <tr><td colspan="3" class="b">Total</td><td class="r b">{{ $totalPorsi }}</td><td></td></tr>
        </tbody>
    </table>

    <h2>Per bangsal</h2>
    @foreach ($perBangsal as $namaBangsal => $baris)
        <table>
            <thead>
                <tr><th colspan="4">{{ $namaBangsal }} · {{ $baris->sum('porsi') }} porsi</th></tr>
                <tr><th>Jenis diet</th><th>Bentuk</th><th class="r">Porsi</th><th>Lauk pengganti</th></tr>
            </thead>
            <tbody>
                @foreach ($baris as $r)
                    <tr>
                        <td>{{ $r['kode_diet'] }} — {{ $r['diet'] }}</td>
                        <td>{{ $r['bentuk'] }}</td>
                        <td class="r b">{{ $r['porsi'] }}</td>
                        <td class="kecil">{{ $r['ganti'] ? $r['pasien_ganti'] : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <p class="kecil">Dicetak {{ now()->format('d-m-Y H:i') }} · GiziCare</p>
</body>
</html>