@extends('layouts.app')
@section('judul', 'Rekomendasi Anggota - HerbaLife Track')

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Rekomendasi Olahraga Anggota</h1>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Nama</th><th class="px-3 py-2 text-right">Target</th><th class="px-3 py-2 text-right">Gap</th>
                    <th class="px-3 py-2">Kategori</th><th class="px-3 py-2">Rekomendasi</th><th class="px-3 py-2">Tanggal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $baris)
                    @php $r = $baris['rekomendasi']; @endphp
                    <tr class="align-top">
                        <td class="px-3 py-2 font-medium">{{ $baris['anggota']->pengguna->nama }}</td>
                        @if ($r)
                            <td class="px-3 py-2 text-right tabular-nums">{{ $r->target->physique_target }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $r->gap_score }}</td>
                            <td class="px-3 py-2">{{ ucfirst($r->aturan->kategori_gap) }}</td>
                            <td class="px-3 py-2">
                                <div>{{ $r->aturan->jenis_olahraga }}</div>
                                <div class="text-xs text-slate-500">{{ $r->aturan->porsi }}</div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $r->tanggal_dibuat->format('d M Y') }}</td>
                        @else
                            <td colspan="5" class="px-3 py-2 text-slate-400">Belum ada rekomendasi</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada anggota aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
        Admin hanya melihat rekomendasi sebagai bahan pendampingan. Rekomendasi bersifat umum dan bukan saran medis.
    </div>
@endsection