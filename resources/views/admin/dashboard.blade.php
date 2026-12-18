@extends('layouts.app')
@section('judul', 'Dashboard Admin - HerbaLife Track')

@php $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500'; @endphp

@section('isi')
    <h1 class="mb-1 text-xl font-bold">Dashboard Komunitas</h1>
    <p class="mb-4 text-sm text-slate-500">{{ $komunitas->nama_komunitas }}</p>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold">{{ $ringkasan['anggota_aktif'] }}</div>
            <div class="text-xs text-slate-500">Anggota aktif</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $ringkasan['rata_berat'] === null ? 'text-slate-300' : '' }}">{{ $ringkasan['rata_berat'] !== null ? $ringkasan['rata_berat'].' kg' : '—' }}</div>
            <div class="text-xs text-slate-500">Rata-rata berat badan</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $ringkasan['rata_lemak'] === null ? 'text-slate-300' : '' }}">{{ $ringkasan['rata_lemak'] !== null ? $ringkasan['rata_lemak'].' %' : '—' }}</div>
            <div class="text-xs text-slate-500">Rata-rata lemak tubuh</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $ringkasan['terakhir'] === null ? 'text-slate-300' : '' }}">{{ $ringkasan['terakhir']?->format('d M Y') ?? '—' }}</div>
            <div class="text-xs text-slate-500">Pemeriksaan terakhir</div>
        </div>
    </div>
    <p class="mt-1 text-xs text-slate-400">Rata-rata dihitung dari pemeriksaan terakhir tiap anggota aktif.</p>

    <section class="mt-4 rounded-lg border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="mb-3 flex max-w-md flex-wrap items-end gap-3">
            <div class="min-w-48 flex-1">
                <label for="parameter" class="mb-1 block text-sm font-medium">Tren rata-rata komunitas</label>
                <select id="parameter" name="parameter" onchange="this.form.submit()" class="{{ $kelas }}">
                    @foreach ($parameter as $kolom => $m)
                        <option value="{{ $kolom }}" @selected($pilihan === $kolom)>{{ $m['label'] }} ({{ $m['satuan'] }})</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="rounded-md border border-slate-300 px-3 py-2 text-sm">Tampilkan</button></noscript>
        </form>

        @if (count($labels) === 0)
            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Belum ada data pemeriksaan. Grafik akan tampil setelah hasil pemeriksaan diinput.
            </div>
        @else
            <div class="relative h-72 w-full"><canvas id="tren" role="img" aria-label="Tren rata-rata {{ $parameter[$pilihan]['label'] }}"></canvas></div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
            <script>
                new Chart(document.getElementById('tren'), {
                    type: 'line',
                    data: {
                        labels: @json($labels),
                        datasets: [{
                            label: @json('Rata-rata '.$parameter[$pilihan]['label'].' ('.$parameter[$pilihan]['satuan'].')'),
                            data: @json($nilai),
                            borderColor: '#0369a1', backgroundColor: 'rgba(3,105,161,0.12)',
                            tension: 0.25, fill: true, pointRadius: 4,
                        }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: false } } },
                });
            </script>
        @endif
    </section>

    <h2 class="mb-2 mt-6 text-base font-semibold">Ringkasan Anggota</h2>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Pemeriksaan terakhir</th><th class="px-3 py-2 text-right">Berat (kg)</th><th class="px-3 py-2 text-right">Lemak (%)</th><th class="px-3 py-2 text-right">Physique</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $baris)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $baris['anggota']->pengguna->nama }}</td>
                        @if ($baris['hasil'])
                            <td class="whitespace-nowrap px-3 py-2">{{ $baris['hasil']->tanggal_pemeriksaan->format('d M Y') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $baris['hasil']->berat_badan }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $baris['hasil']->lemak_tubuh }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $baris['hasil']->physique_rating }}</td>
                        @else
                            <td colspan="4" class="px-3 py-2 text-slate-400">Belum diperiksa</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Belum ada anggota aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection