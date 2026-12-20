@extends('layouts.app')
@section('judul', 'Ekspor Laporan - HerbaLife Track')

@php
    $admin = auth()->user()->adalahAdmin();
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';

    // Nilai awal berasal dari input lama (setelah gagal validasi) atau dari tautan "Ekspor Laporan" di halaman Hasil Pemeriksaan.
    $jenis = old('jenis', request('jenis', 'pemeriksaan_anggota'));
    $dipilih = collect(old('id_anggota', (array) request('id_anggota', [])))->map(fn ($v) => (int) $v)->all();
    $susunan = old('susunan', request('susunan', 'per_anggota'));
    $format = old('format', request('format', 'pdf'));
    $awal = old('rentang_awal', request('rentang_awal'));
    $akhir = old('rentang_akhir', request('rentang_akhir'));
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Ekspor Laporan</h1>

    @if ($errors->any())
        <div class="mb-3 max-w-2xl rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('ekspor.unduh') }}" class="grid max-w-2xl gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            @if ($admin)
                <label for="jenis" class="mb-1 block text-sm font-medium">Jenis laporan</label>
                <select id="jenis" name="jenis" class="{{ $kelas }}">
                    <option value="pemeriksaan_anggota" @selected($jenis === 'pemeriksaan_anggota')>Pemeriksaan anggota</option>
                    <option value="analitik_komunitas" @selected($jenis === 'analitik_komunitas')>Analitik komunitas</option>
                </select>
            @else
                <span class="mb-1 block text-sm font-medium">Jenis laporan</span>
                <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm">Pemeriksaan pribadi</div>
            @endif
        </div>

        @if ($admin)
            <div id="blok-anggota" class="sm:col-span-2">
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-medium">Anggota</span>
                    <span class="text-xs">
                        <button type="button" id="pilih-semua" class="text-sky-700 underline">Pilih semua</button> ·
                        <button type="button" id="hapus-pilihan" class="text-sky-700 underline">Hapus pilihan</button>
                    </span>
                </div>
                <div class="max-h-48 overflow-y-auto rounded-md border border-slate-300 p-2">
                    @forelse ($daftarAnggota as $a)
                        <label class="flex items-center gap-2 py-0.5 text-sm">
                            <input type="checkbox" name="id_anggota[]" value="{{ $a->id_pengguna }}" @checked(in_array($a->id_pengguna, $dipilih, true))>
                            {{ $a->pengguna->nama }}@unless ($a->pengguna->status_aktif) <span class="text-xs text-slate-400">(nonaktif)</span>@endunless
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada anggota.</p>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-slate-500">Tidak ada yang dicentang berarti semua anggota.</p>
            </div>

            <div id="blok-susunan" class="sm:col-span-2">
                <label for="susunan" class="mb-1 block text-sm font-medium">Susunan laporan</label>
                <select id="susunan" name="susunan" class="{{ $kelas }}">
                    <option value="per_anggota" @selected($susunan === 'per_anggota')>Per anggota (PDF: satu bagian per anggota; Excel: satu sheet per anggota)</option>
                    <option value="gabungan" @selected($susunan === 'gabungan')>Gabungan satu tabel (diurutkan physique rating tertinggi)</option>
                </select>
            </div>
        @endif

        <div>
            <label for="format" class="mb-1 block text-sm font-medium">Format</label>
            <select id="format" name="format" required class="{{ $kelas }}">
                <option value="pdf" @selected($format === 'pdf')>PDF</option>
                <option value="xlsx" @selected($format === 'xlsx')>Excel (.xlsx)</option>
            </select>
        </div>
        <div class="hidden sm:block"></div>
        <div>
            <label for="rentang_awal" class="mb-1 block text-sm font-medium">Tanggal awal <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="rentang_awal" type="date" name="rentang_awal" value="{{ $awal }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="rentang_akhir" class="mb-1 block text-sm font-medium">Tanggal akhir <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="rentang_akhir" type="date" name="rentang_akhir" value="{{ $akhir }}" class="{{ $kelas }}">
        </div>

        <div class="sm:col-span-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Unduh Laporan</button>
        </div>
    </form>

    @if (! $admin)
        <div class="mt-4 max-w-2xl rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Untuk user, hanya laporan pemeriksaan pribadi yang tersedia.
        </div>
    @else
        <script>
            (function () {
                const jenis = document.getElementById('jenis');
                const blokAnggota = document.getElementById('blok-anggota');
                const blokSusunan = document.getElementById('blok-susunan');
                const kotak = blokAnggota.querySelectorAll('input[type=checkbox]');
                const susunan = document.getElementById('susunan');

                function atur() {
                    const analitik = jenis.value === 'analitik_komunitas';
                    [blokAnggota, blokSusunan].forEach(function (b) { b.classList.toggle('hidden', analitik); });
                    kotak.forEach(function (k) { k.disabled = analitik; });   // input disabled tidak ikut terkirim
                    susunan.disabled = analitik;
                }
                jenis.addEventListener('change', atur);
                document.getElementById('pilih-semua').addEventListener('click', function () { kotak.forEach(function (k) { k.checked = true; }); });
                document.getElementById('hapus-pilihan').addEventListener('click', function () { kotak.forEach(function (k) { k.checked = false; }); });
                atur();
            })();
        </script>
    @endif
@endsection