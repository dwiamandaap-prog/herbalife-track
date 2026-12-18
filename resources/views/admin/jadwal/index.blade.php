@extends('layouts.app')
@section('judul', 'Jadwal Pemeriksaan - HerbaLife Track')

@php
    use App\Support\Tanggal;
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Jadwal Pemeriksaan</h1>

    <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
        Jadwal default: setiap <strong>{{ $komunitas->hari_default }}</strong> pukul <strong>{{ substr($komunitas->jam_default, 0, 5) }}</strong>
        di <strong>{{ $komunitas->lokasi }}</strong>. Perubahan hanya berlaku untuk sesi yang diubah; sesi lain tetap memakai jadwal default.
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Lokasi</th><th class="px-3 py-2">Jenis</th><th class="px-3 py-2">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $j)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 font-medium">{{ Tanggal::panjang($j->tanggal) }}</td>
                        <td class="px-3 py-2">{{ $j->waktuTampil() }}</td>
                        <td class="px-3 py-2">{{ $j->lokasi ?: $komunitas->lokasi }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded-full px-2 py-0.5 text-xs {{ $j->jenis_jadwal === 'override' ? 'bg-sky-100 text-sky-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $j->jenis_jadwal === 'override' ? 'Override' : 'Default' }}
                            </span>
                        </td>
                        <td class="px-3 py-2"><a href="{{ route('admin.jadwal.index', ['ubah' => $j->id_jadwal]) }}#formulir" class="text-sky-700 underline">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Belum ada jadwal mendatang. Periksa pengaturan hari dan jam default komunitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($ubah)
        <section id="formulir" class="mt-6 max-w-xl rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-1 text-base font-semibold">Ubah Jadwal</h2>
            <p class="mb-3 text-sm text-slate-500">Sesi saat ini: {{ Tanggal::panjang($ubah->tanggal) }}, {{ $ubah->waktuTampil() }}</p>

            @if ($errors->any())
                <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.jadwal.update', $ubah->id_jadwal) }}" class="grid gap-4 sm:grid-cols-2" novalidate>
                @csrf @method('PUT')
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal baru</label>
                    <input id="tanggal" type="date" name="tanggal" min="{{ today()->toDateString() }}" required
                           value="{{ old('tanggal', $ubah->tanggal->format('Y-m-d')) }}" class="{{ $kelas }}">
                </div>
                <div>
                    <label for="waktu" class="mb-1 block text-sm font-medium">Waktu baru</label>
                    <input id="waktu" type="time" name="waktu" required value="{{ old('waktu', $ubah->waktuTampil()) }}" class="{{ $kelas }}">
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan Jadwal</button>
                    <a href="{{ route('admin.jadwal.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </section>
    @endif
@endsection