@php
    $pengguna = auth()->user();
    $menu = $pengguna->adalahAdmin()
        ? [
            ['Dashboard', route('admin.dashboard'), 'admin.dashboard'],
            ['Kelola Anggota', route('admin.anggota.index'), 'admin.anggota.*'],
            ['Input Pemeriksaan', route('admin.pemeriksaan.index'), 'admin.pemeriksaan.*'],
            ['Hasil Pemeriksaan', route('admin.hasil.index'), 'admin.hasil.*'],
            ['Jadwal Pemeriksaan', route('admin.jadwal.index'), 'admin.jadwal.*'],
            ['Pengingat WhatsApp', route('admin.pengingat.index'), 'admin.pengingat.*'],
            ['Rekomendasi Anggota', route('admin.rekomendasi.index'), 'admin.rekomendasi.*'],
            ['Ekspor Laporan', route('ekspor.index'), 'ekspor.*'],
        ]
        : [
            ['Riwayat Pemeriksaan', route('riwayat.index'), 'riwayat.*'],
            ['Grafik Tren', route('grafik.index'), 'grafik.*'],
            ['Target dan Rekomendasi', route('target.index'), 'target.*'],
            ['Ekspor Laporan', route('ekspor.index'), 'ekspor.*'],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'HerbaLife Track')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<div class="flex min-h-screen flex-col md:flex-row">
    <aside class="bg-white md:w-60 md:shrink-0 md:border-r md:border-slate-200">
        <div class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white">
            <span class="text-sm font-semibold">HerbaLife Track</span>
            <span class="text-xs text-slate-300">{{ $pengguna->adalahAdmin() ? 'Admin' : 'Anggota' }}</span>
        </div>
        <nav class="flex gap-1 overflow-x-auto p-2 md:flex-col md:overflow-visible">
            @foreach ($menu as [$label, $url, $pola])
                @if ($url)
                    <a href="{{ $url }}"
                       class="whitespace-nowrap rounded-md px-3 py-2 text-sm {{ request()->routeIs($pola) ? 'bg-sky-100 font-semibold text-sky-900' : 'text-slate-700 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @else
                    <span class="cursor-not-allowed whitespace-nowrap rounded-md px-3 py-2 text-sm text-slate-400" title="Tersedia di fase berikutnya">{{ $label }}</span>
                @endif
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="md:mt-4">
                @csrf
                <button type="submit" class="w-full whitespace-nowrap rounded-md px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">Keluar</button>
            </form>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-4 md:p-6">
        <div class="mb-4 text-right text-sm text-slate-500">{{ $pengguna->nama }}</div>
        @include('partials.pesan')
        @yield('isi')
    </main>
</div>
</body>
</html>
