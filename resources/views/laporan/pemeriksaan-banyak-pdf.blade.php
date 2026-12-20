<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .meta { margin-bottom: 10px; color: #475569; }
        .bagian + .bagian { page-break-before: always; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: right; }
        th { background: #e2e8f0; }
        th:first-child, td:first-child { text-align: left; }
        tr:nth-child(even) td { background: #f8fafc; }
        .foot { margin-top: 8px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    @foreach ($kelompok as $k)
        <div class="bagian">
            <h1>Laporan Hasil Pemeriksaan — {{ $k['nama'] }}</h1>
            <div class="meta">
                {{ $komunitas->nama_komunitas }}
                &nbsp;|&nbsp; Periode: {{ $awal ? \Carbon\Carbon::parse($awal)->format('d M Y') : 'awal' }}
                s.d. {{ $akhir ? \Carbon\Carbon::parse($akhir)->format('d M Y') : 'terbaru' }}
                &nbsp;|&nbsp; Dicetak: {{ now()->format('d M Y H:i') }}
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        @foreach ($parameter as $m)
                            <th>{{ $m['label'] }}<br>({{ $m['satuan'] }})</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($k['hasil'] as $h)
                        <tr>
                            <td>{{ $h->tanggal_pemeriksaan->format('d M Y') }}</td>
                            @foreach (array_keys($parameter) as $kolom)
                                <td>{{ $h->{$kolom} }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="foot">HerbaLife Track. Data pemeriksaan bersifat pribadi dan bukan diagnosis medis.</div>
        </div>
    @endforeach
</body>
</html>