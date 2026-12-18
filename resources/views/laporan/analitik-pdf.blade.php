<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 14px 0 4px; }
        .meta { margin-bottom: 8px; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 3px 4px; text-align: right; }
        th { background: #e2e8f0; }
        th:first-child, td:first-child { text-align: left; }
        tr:nth-child(even) td { background: #f8fafc; }
        .foot { margin-top: 8px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    <h1>Laporan Analitik Komunitas — {{ $komunitas->nama_komunitas }}</h1>
    <div class="meta">
        Periode: {{ $awal ? \Carbon\Carbon::parse($awal)->format('d M Y') : 'awal' }}
        s.d. {{ $akhir ? \Carbon\Carbon::parse($akhir)->format('d M Y') : 'terbaru' }}
        &nbsp;|&nbsp; Anggota aktif: {{ $jumlahAnggota }}
        &nbsp;|&nbsp; Dicetak: {{ now()->format('d M Y H:i') }}
    </div>

    <h2>Pemeriksaan terakhir tiap anggota</h2>
    <table>
        <thead>
            <tr>
                <th>Nama</th><th>Tanggal</th>
                @foreach ($parameter as $m)<th>{{ $m['label'] }}<br>({{ $m['satuan'] }})</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($terbaru as $h)
                <tr>
                    <td>{{ $h->anggota->pengguna->nama }}</td>
                    <td>{{ $h->tanggal_pemeriksaan->format('d M Y') }}</td>
                    @foreach (array_keys($parameter) as $kolom)<td>{{ $h->{$kolom} }}</td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Rata-rata komunitas per tanggal pemeriksaan</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th><th>Jumlah data</th>
                @foreach ($parameter as $m)<th>{{ $m['label'] }}<br>({{ $m['satuan'] }})</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($tren as $t)
                <tr>
                    <td>{{ $t['tanggal']->format('d M Y') }}</td>
                    <td>{{ $t['jumlah'] }}</td>
                    @foreach (array_keys($parameter) as $kolom)<td>{{ $t['rata'][$kolom] }}</td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="foot">HerbaLife Track. Data pemeriksaan bersifat pribadi dan bukan diagnosis medis.</div>
</body>
</html>