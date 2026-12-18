@extends('layouts.app')
@section('judul', 'Pengingat WhatsApp - HerbaLife Track')

@php
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
    $label = ['belum_dikirim' => 'Belum dikirim', 'sudah_dikirim' => 'Sudah dikirim', 'dilewati' => 'Dilewati', 'kedaluwarsa' => 'Kedaluwarsa'];
    $warna = [
        'belum_dikirim' => 'bg-amber-100 text-amber-900', 'sudah_dikirim' => 'bg-emerald-100 text-emerald-800',
        'dilewati' => 'bg-slate-200 text-slate-600', 'kedaluwarsa' => 'bg-red-100 text-red-700',
    ];
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Pengingat Jadwal via WhatsApp</h1>

    <form method="GET" action="{{ route('admin.pengingat.index') }}" class="mb-4 flex max-w-xl flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
        <div class="min-w-48 flex-1">
            <label for="jenis" class="mb-1 block text-sm font-medium">Jenis pengingat</label>
            <select id="jenis" name="jenis" class="{{ $kelas }}">
                <option value="H-1" @selected($jenis === 'H-1')>H-1 (besok)</option>
                <option value="HARI-H" @selected($jenis === 'HARI-H')>Hari-H (hari ini)</option>
            </select>
        </div>
        <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Tampilkan</button>
    </form>

    @if (! $jadwal)
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Belum ada pengingat yang perlu dikirim: tidak ada jadwal pemeriksaan pada {{ $tanggalTargetTeks }}.
        </div>
    @else
        <div class="mb-4 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm">
            <span class="text-slate-500">Sesi pemeriksaan:</span>
            <strong>{{ $tanggalJadwalTeks }}, {{ $jadwal->waktuTampil() }}</strong> di {{ $lokasi }}
            <span class="ml-1 rounded-full px-2 py-0.5 text-xs {{ $jadwal->jenis_jadwal === 'override' ? 'bg-sky-100 text-sky-800' : 'bg-slate-200 text-slate-600' }}">{{ $jadwal->jenis_jadwal === 'override' ? 'Override' : 'Default' }}</span>
        </div>

        <section class="mb-4 max-w-3xl rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-1 text-base font-semibold">Template pesan {{ $jenis === 'H-1' ? 'H-1' : 'Hari-H' }}</h2>
            <p class="mb-2 text-xs text-slate-500">Penanda yang wajib ada: {nama} {tanggal} {waktu} {lokasi}</p>
            <form method="POST" action="{{ route('admin.pengingat.template') }}" novalidate>
                @csrf @method('PUT')
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <textarea name="isi_template" rows="3" class="{{ $kelas }}">{{ old('isi_template', $template->isi_template) }}</textarea>
                @error('isi_template')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                <button type="submit" class="mt-2 rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Simpan Template</button>
            </form>
        </section>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Nomor WhatsApp</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($daftar as $p)
                        @php $tautan = $p->buatTautanWhatsApp(); $bisaKirim = in_array($p->status_kirim, ['belum_dikirim', 'dilewati'], true); @endphp
                        <tr class="align-top">
                            <td class="px-3 py-2">
                                <div class="font-medium">{{ $p->anggota->pengguna->nama }}</div>
                                <div class="mt-0.5 max-w-md text-xs text-slate-500">{{ $p->isi_pesan }}</div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $p->anggota->nomor_whatsapp ?: '(kosong)' }}</td>
                            <td class="px-3 py-2"><span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs {{ $warna[$p->status_kirim] }}">{{ $label[$p->status_kirim] }}</span></td>
                            <td class="px-3 py-2">
                                @if ($bisaKirim)
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        @if ($tautan)
                                            <a href="{{ $tautan }}" target="_blank" rel="noopener noreferrer" class="rounded-md bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700">Kirim via WhatsApp</a>
                                        @else
                                            <span class="text-xs text-red-700">Nomor WhatsApp belum valid. Perbarui di Kelola Anggota.</span>
                                        @endif
                                        <form method="POST" action="{{ route('admin.pengingat.terkirim', $p->id_pengingat) }}">@csrf
                                            <button class="text-sky-700 underline">Tandai sudah dikirim</button></form>
                                        @if ($p->status_kirim === 'belum_dikirim')
                                            <form method="POST" action="{{ route('admin.pengingat.lewati', $p->id_pengingat) }}">@csrf
                                                <button class="text-slate-600 underline">Lewati</button></form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">Belum ada anggota aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Setelah pesan dikirim di WhatsApp, kembali ke halaman ini lalu tandai <strong>Sudah dikirim</strong> atau <strong>Lewati</strong>.
            Jika WhatsApp tidak terbuka, salin pesan di bawah nama anggota dan kirim secara manual.
        </div>
    @endif
@endsection