@extends('layouts.app')
@section('judul', 'Riwayat Pemeriksaan - HerbaLife Track')

@section('isi')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold">Riwayat Pemeriksaan Saya</h1>
        <a href="{{ route('ekspor.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">Ekspor Laporan</a>
    </div>

    @if ($riwayat->isEmpty())
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Belum ada data pemeriksaan. Data akan tampil setelah admin menginput hasil pemeriksaan.
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-2">Tanggal</th>
                        @foreach ($parameter as $m)
                            <th class="whitespace-nowrap px-3 py-2 text-right">{{ $m['label'] }} <span class="normal-case">({{ $m['satuan'] }})</span></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($riwayat as $h)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2 font-medium">{{ $h->tanggal_pemeriksaan->format('d M Y') }}</td>
                            @foreach (array_keys($parameter) as $kolom)
                                <td class="px-3 py-2 text-right tabular-nums">{{ $h->{$kolom} }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection