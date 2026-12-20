@extends('layouts.app')
@section('judul', 'Kelola Anggota - HerbaLife Track')

@php
    $mode = $anggotaUbah ? 'ubah' : 'tambah';
    $nilai = fn ($kolom, $bawaan = '') => old($kolom, $bawaan);
    $label = ['aktif' => 'Aktif', 'menunggu_password' => 'Menunggu password', 'nonaktif' => 'Nonaktif'];
    $warna = ['aktif' => 'bg-emerald-100 text-emerald-800', 'menunggu_password' => 'bg-amber-100 text-amber-900', 'nonaktif' => 'bg-slate-200 text-slate-600'];
    $kelasInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Kelola Akun Anggota</h1>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Email</th><th class="px-3 py-2">Nomor WhatsApp</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Keanggotaan</th><th class="px-3 py-2">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $a)
                    @php $status = $a->pengguna->statusAkun(); @endphp
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $a->pengguna->nama }}</td>
                        <td class="px-3 py-2">{{ $a->pengguna->email }}</td>
                        <td class="px-3 py-2">{{ $a->nomor_whatsapp }}</td>
                        <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $warna[$status] }}">{{ $label[$status] }}</span></td>
                        <td class="px-3 py-2">
                            @php $periode = $a->periode; $terakhir = $periode->first(); @endphp
                            @if ($terakhir)
                                @if ($terakhir->tanggal_nonaktif)
                                    <div>Aktif: {{ $terakhir->tanggal_aktif->format('d M Y') }}</div>
                                    <div>Nonaktif: {{ $terakhir->tanggal_nonaktif->format('d M Y') }}</div>
                                @else
                                    <div>Aktif sejak {{ $terakhir->tanggal_aktif->format('d M Y') }}</div>
                                @endif
                                @if ($periode->count() > 1)
                                    <details class="mt-1 text-xs text-slate-500">
                                        <summary class="cursor-pointer">{{ $periode->count() - 1 }} periode sebelumnya</summary>
                                        <ul class="mt-1 space-y-0.5">
                                            @foreach ($periode->skip(1) as $p)
                                                <li>{{ $p->tanggal_aktif->format('d M Y') }} – {{ $p->tanggal_nonaktif?->format('d M Y') ?? 'sekarang' }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                @if ($status !== 'nonaktif')
                                    <a href="{{ route('admin.anggota.index', ['ubah' => $a->id_pengguna]) }}#formulir" class="text-sky-700 underline">Ubah</a>
                                @endif
                                @if ($status === 'menunggu_password')
                                    <form method="POST" action="{{ route('admin.anggota.kirim-ulang', $a->id_pengguna) }}">@csrf
                                        <button class="text-sky-700 underline">Kirim ulang tautan</button></form>
                                @endif
                                @if ($status !== 'nonaktif')
                                    <form method="POST" action="{{ route('admin.anggota.nonaktifkan', $a->id_pengguna) }}"
                                          onsubmit="return confirm('Nonaktifkan akun {{ e($a->pengguna->nama) }}? Anggota tidak dapat login, riwayat pemeriksaan tetap tersimpan.')">@csrf
                                        <button class="text-red-700 underline">Nonaktifkan</button></form>
                                @else
                                    <form method="POST" action="{{ route('admin.anggota.aktifkan', $a->id_pengguna) }}"
                                          onsubmit="return confirm('Aktifkan kembali akun {{ e($a->pengguna->nama) }}? Periode keanggotaan baru dimulai hari ini.')">@csrf
                                        <button class="text-emerald-700 underline">Aktifkan kembali</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada anggota. Tambahkan anggota pertama lewat formulir di bawah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <section id="formulir" class="mt-6 max-w-3xl rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-3 text-base font-semibold">{{ $mode === 'ubah' ? 'Ubah Data Anggota' : 'Formulir Anggota Baru' }}</h2>

        @if ($errors->any())
            <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" novalidate
              action="{{ $mode === 'ubah' ? route('admin.anggota.update', $anggotaUbah->id_pengguna) : route('admin.anggota.store') }}"
              class="grid gap-4 sm:grid-cols-2">
            @csrf
            @if ($mode === 'ubah') @method('PUT') @endif

            <div>
                <label class="mb-1 block text-sm font-medium" for="nama">Nama lengkap</label>
                <input id="nama" name="nama" value="{{ $nilai('nama', $anggotaUbah?->pengguna->nama) }}" required class="{{ $kelasInput }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ $nilai('email', $anggotaUbah?->pengguna->email) }}" required class="{{ $kelasInput }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="nomor_whatsapp">Nomor WhatsApp</label>
                <input id="nomor_whatsapp" name="nomor_whatsapp" inputmode="numeric" placeholder="62812xxxxxxx" value="{{ $nilai('nomor_whatsapp', $anggotaUbah?->nomor_whatsapp) }}" required class="{{ $kelasInput }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="tanggal_lahir">Tanggal lahir</label>
                <input id="tanggal_lahir" type="date" name="tanggal_lahir" value="{{ $nilai('tanggal_lahir', $anggotaUbah?->tanggal_lahir?->format('Y-m-d')) }}" required class="{{ $kelasInput }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="jenis_kelamin">Jenis kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required class="{{ $kelasInput }}">
                    <option value="">Pilih…</option>
                    @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $k => $v)
                        <option value="{{ $k }}" @selected($nilai('jenis_kelamin', $anggotaUbah?->jenis_kelamin) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 sm:col-span-2">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    {{ $mode === 'ubah' ? 'Simpan Perubahan' : 'Simpan dan Kirim Tautan Password' }}
                </button>
                @if ($mode === 'ubah')
                    <a href="{{ route('admin.anggota.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a>
                @endif
            </div>
        </form>
    </section>
@endsection