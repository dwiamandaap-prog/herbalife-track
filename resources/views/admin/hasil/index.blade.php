@extends('layouts.app')
@section('judul', 'Hasil Pemeriksaan Anggota - HerbaLife Track')

@php
    $kelas = 'rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
    $panah = fn ($k) => $urut === $k ? ($arah === 'asc' ? ' ▲' : ' ▼') : '';
    $tautanUrut = fn ($k) => request()->fullUrlWithQuery([
        'urut' => $k,
        'arah' => ($urut === $k && $arah === 'asc') ? 'desc' : 'asc',
        'page' => null,
    ]);
    $kolomTabel = ['nama' => 'Nama', 'tanggal_pemeriksaan' => 'Tanggal'];
    foreach ($parameter as $kunci => $m) {
        $kolomTabel[$kunci] = $m['label'].' ('.$m['satuan'].')';
    }
@endphp

@section('isi')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold">Hasil Pemeriksaan Anggota</h1>
        <a href="{{ $tautanEkspor }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Ekspor Laporan</a>
    </div>

    @if ($errors->any())
        <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.hasil.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-3">
        <input type="hidden" name="urut" value="{{ $urut }}">
        <input type="hidden" name="arah" value="{{ $arah }}">

        <details class="relative">
            <summary class="{{ $kelas }} cursor-pointer select-none bg-white">
                Anggota: {{ count($dipilih) ? count($dipilih).' dipilih' : 'semua' }}
            </summary>
            <div class="absolute z-10 mt-1 max-h-60 w-64 overflow-y-auto rounded-md border border-slate-300 bg-white p-2 shadow-lg">
                @foreach ($daftarAnggota as $a)
                    <label class="flex items-center gap-2 py-0.5 text-sm">
                        <input type="checkbox" name="id_anggota[]" value="{{ $a->id_pengguna }}" @checked(in_array($a->id_pengguna, $dipilih, true))>
                        {{ $a->pengguna->nama }}@unless ($a->pengguna->status_aktif) <span class="text-xs text-slate-400">(nonaktif)</span>@endunless
                    </label>
                @endforeach
                <p class="mt-1 border-t border-slate-100 pt-1 text-xs text-slate-500">Tidak ada yang dicentang = semua anggota.</p>
            </div>
        </details>

        <div>
            <label for="rentang_awal" class="mb-1 block text-xs text-slate-500">Tanggal awal</label>
            <input id="rentang_awal" type="date" name="rentang_awal" value="{{ $awal }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="rentang_akhir" class="mb-1 block text-xs text-slate-500">Tanggal akhir</label>
            <input id="rentang_akhir" type="date" name="rentang_akhir" value="{{ $akhir }}" class="{{ $kelas }}">
        </div>

        <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">Terapkan</button>
        <a href="{{ route('admin.hasil.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Atur ulang</a>
    </form>

    <p class="mb-2 text-sm text-slate-600">
        {{ $baris->total() }} hasil pemeriksaan dari {{ $jumlahAnggota }} anggota.
        Klik judul kolom untuk mengurutkan.
    </p>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500">
                <tr>
                    @foreach ($kolomTabel as $kunci => $judul)
                        <th class="whitespace-nowrap px-3 py-2 {{ in_array($kunci, ['nama', 'tanggal_pemeriksaan']) ? '' : 'text-right' }}">
                            <a href="{{ $tautanUrut($kunci) }}" class="{{ $urut === $kunci ? 'font-bold text-slate-900' : 'hover:text-slate-900' }}">{{ $judul }}{{ $panah($kunci) }}</a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($baris as $h)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 font-medium">{{ $h->nama_anggota }}</td>
                        <td class="whitespace-nowrap px-3 py-2">{{ $h->tanggal_pemeriksaan->format('d M Y') }}</td>
                        @foreach (array_keys($parameter) as $kolom)
                            <td class="px-3 py-2 text-right tabular-nums">{{ $h->{$kolom} }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($kolomTabel) }}" class="px-3 py-6 text-center text-slate-500">Tidak ada hasil pemeriksaan pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $baris->links() }}</div>
@endsection