<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Etiket Makanan</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #111; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 6mm 5mm; }
        td.etiket { width: 50%; vertical-align: top; border: 1.5px dashed #555; border-radius: 6px; padding: 3mm 4mm; height: 42mm; }
        tr { page-break-inside: avoid; }
        .atas { font-size: 8pt; color: #555; }
        .kanan { float: right; }
        .nama { font-size: 13pt; font-weight: bold; margin-top: 2mm; }
        .kecil { font-size: 8pt; color: #555; }
        .diet { margin-top: 2mm; }
        .alergi { margin-top: 2mm; background: #ffe0e3; color: #b00020; font-weight: bold; padding: 1.5mm 2mm; border-radius: 3px; }
        .ganti { margin-top: 1.5mm; background: #fff2b0; font-weight: bold; padding: 1mm 2mm; border-radius: 3px; font-size: 8.5pt; }
    </style>
</head>
<body>
    <table class="grid">
        @foreach ($etiket->chunk(2) as $baris)
            <tr>
                @foreach ($baris as $e)
                    <td class="etiket">
                        <div class="atas">
                            {{ $e['bangsal'] }} · Kamar {{ $e['kamar'] }}
                            <span class="kanan">{{ $e['waktu'] }} {{ $e['jam'] }} · {{ $e['tanggal'] }}</span>
                        </div>
                        <div class="nama">{{ $e['nama'] }}</div>
                        <div class="kecil">RM {{ $e['no_rm'] }} · Lahir {{ $e['tgl_lahir'] ?? '-' }}</div>

                        <div class="diet">
                            <b>Diet:</b> {{ $e['kode_diet'] }} — {{ $e['diet'] }} · {{ $e['bentuk'] }}
                        </div>
                        @if ($e['lauk_pengganti'])
                            <div class="ganti">LAUK PENGGANTI (menu mengandung {{ $e['bentrok'] }})</div>
                        @endif
                        @if ($e['catatan'])
                            <div class="kecil"><b>Catatan:</b> {{ $e['catatan'] }}</div>
                        @endif

                        @if ($e['alergi'])
                            <div class="alergi">ALERGI: {{ $e['alergi'] }}</div>
                        @endif
                    </td>
                @endforeach
                @if ($baris->count() < 2)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>