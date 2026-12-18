@extends('layouts.app')
@section('judul', 'Input Pemeriksaan - HerbaLife Track')

@php
    $mode = $ubah ? 'ubah' : 'tambah';
    $nilai = fn ($kolom, $bawaan = null) => old($kolom, $bawaan);
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Input Hasil Pemeriksaan</h1>

    <section class="max-w-4xl rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 text-base font-semibold">{{ $mode === 'ubah' ? 'Ubah Data Pemeriksaan' : 'Data Pemeriksaan Baru' }}</h2>

        @if ($errors->any())
            <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" novalidate class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
              action="{{ $mode === 'ubah' ? route('admin.pemeriksaan.update', $ubah->id_pemeriksaan) : route('admin.pemeriksaan.store') }}">
            @csrf
            @if ($mode === 'ubah') @method('PUT') @endif

            <div class="sm:col-span-1">
                <label for="id_anggota" class="mb-1 block text-sm font-medium">Anggota</label>
                @if ($mode === 'ubah')
                    <input value="{{ $ubah->anggota->pengguna->nama }}" disabled class="{{ $kelas }} bg-slate-100">
                @else
                    <select id="id_anggota" name="id_anggota" required class="{{ $kelas }}">
                        <option value="">Pilih anggota…</option>
                        @foreach ($anggotaPilihan as $a)
                            <option value="{{ $a->id_pengguna }}" @selected((string) $nilai('id_anggota') === (string) $a->id_pengguna)>{{ $a->pengguna->nama }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label for="tanggal_pemeriksaan" class="mb-1 block text-sm font-medium">Tanggal pemeriksaan</label>
                <input id="tanggal_pemeriksaan" type="date" name="tanggal_pemeriksaan" max="{{ now()->toDateString() }}" required
                       value="{{ $nilai('tanggal_pemeriksaan', $ubah?->tanggal_pemeriksaan->format('Y-m-d') ?? now()->toDateString()) }}"
                       class="{{ $kelas }}">
            </div>
            <div class="hidden lg:block"></div>

            @foreach ($parameter as $kolom => $m)
                <div>
                    <label for="{{ $kolom }}" class="mb-1 block text-sm font-medium">
                        {{ $m['label'] }} <span class="font-normal text-slate-500">({{ $m['satuan'] }})</span>
                    </label>
                    <input id="{{ $kolom }}" name="{{ $kolom }}" required inputmode="{{ $m['langkah'] < 1 ? 'decimal' : 'numeric' }}"
                           placeholder="{{ $m['min'] }} – {{ $m['max'] }}"
                           value="{{ $nilai($kolom, $ubah?->$kolom) }}" class="{{ $kelas }}">
                </div>
            @endforeach

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    {{ $mode === 'ubah' ? 'Simpan Perubahan' : 'Simpan' }}
                </button>
                @if ($mode === 'ubah')
                    <a href="{{ route('admin.pemeriksaan.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a>
                @endif
            </div>
        </form>
    </section>

    <h2 class="mb-2 mt-8 text-base font-semibold">Data Pemeriksaan Terbaru</h2>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Anggota</th><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2">Berat (kg)</th><th class="px-3 py-2">Lemak (%)</th><th class="px-3 py-2">Physique</th><th class="px-3 py-2">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($terbaru as $p)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $p->anggota->pengguna->nama }}</td>
                        <td class="px-3 py-2">{{ $p->tanggal_pemeriksaan->format('d M Y') }}</td>
                        <td class="px-3 py-2">{{ $p->berat_badan }}</td>
                        <td class="px-3 py-2">{{ $p->lemak_tubuh }}</td>
                        <td class="px-3 py-2">{{ $p->physique_rating }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.pemeriksaan.index', ['ubah' => $p->id_pemeriksaan]) }}" class="text-sky-700 underline">Ubah</a>
                                <form method="POST" action="{{ route('admin.pemeriksaan.destroy', $p->id_pemeriksaan) }}"
                                      onsubmit="return confirm('Hapus data pemeriksaan {{ e($p->anggota->pengguna->nama) }} tanggal {{ $p->tanggal_pemeriksaan->format('d M Y') }}? Data tidak tampil lagi di riwayat dan grafik, tetapi tetap tersimpan.')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-700 underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada data pemeriksaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection