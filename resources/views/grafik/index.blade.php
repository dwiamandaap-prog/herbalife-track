@extends('layouts.app')
@section('judul', 'Grafik Tren - HerbaLife Track')

@php $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500'; @endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Grafik Tren Pemeriksaan</h1>

    <form method="GET" action="{{ route('grafik.index') }}" class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-4 sm:items-end">
        <div>
            <label for="parameter" class="mb-1 block text-sm font-medium">Parameter</label>
            <select id="parameter" name="parameter" class="{{ $kelas }}">
                @foreach ($parameter as $kolom => $m)
                    <option value="{{ $kolom }}" @selected($pilihan === $kolom)>{{ $m['label'] }} ({{ $m['satuan'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal_awal" class="mb-1 block text-sm font-medium">Tanggal awal</label>
            <input id="tanggal_awal" type="date" name="tanggal_awal" value="{{ $tanggalAwal }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="tanggal_akhir" class="mb-1 block text-sm font-medium">Tanggal akhir</label>
            <input id="tanggal_akhir" type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="{{ $kelas }}">
        </div>
        <div>
            <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Terapkan Filter</button>
        </div>
    </form>

    @if ($galat)
        <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ $galat }}</div>
    @endif

    @if ($belumAda)
        <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Data belum tersedia. Grafik akan tampil setelah admin menginput hasil pemeriksaan.
        </div>
    @else
        @if ($kosong)
            <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Tidak ada data pada rentang tanggal yang dipilih.
            </div>
        @endif

        <div class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
            <div class="relative h-72 w-full"><canvas id="grafik" aria-label="Grafik tren {{ $parameter[$pilihan]['label'] }}" role="img"></canvas></div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                const label = @json($parameter[$pilihan]['label'].' ('.$parameter[$pilihan]['satuan'].')');
                new Chart(document.getElementById('grafik'), {
                    type: 'line',
                    data: {
                        labels: @json($labels),
                        datasets: [{
                            label: label,
                            data: @json($nilai),
                            borderColor: '#0369a1',
                            backgroundColor: 'rgba(3,105,161,0.12)',
                            tension: 0.25,
                            fill: true,
                            pointRadius: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: false } },
                    },
                });
            })();
        </script>
    @endif
@endsection