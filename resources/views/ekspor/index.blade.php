@extends('layouts.app')
@section('judul', 'Ekspor Laporan - HerbaLife Track')

@php
    $admin = auth()->user()->adalahAdmin();
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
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
                    <option value="pemeriksaan_anggota" @selected(old('jenis', 'pemeriksaan_anggota') === 'pemeriksaan_anggota')>Pemeriksaan anggota</option>
                    <option value="analitik_komunitas" @selected(old('jenis') === 'analitik_komunitas')>Analitik komunitas</option>
                </select>
            @else
                <span class="mb-1 block text-sm font-medium">Jenis laporan</span>
                <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm">Pemeriksaan pribadi</div>
            @endif
        </div>

        @if ($admin)
            <div id="blok-anggota" class="sm:col-span-2">
                <label for="id_anggota" class="mb-1 block text-sm font-medium">Anggota</label>
                <select id="id_anggota" name="id_anggota" required class="{{ $kelas }}">
                    <option value="">Pilih anggota…</option>
                    @foreach ($daftarAnggota as $a)
                        <option value="{{ $a->id_pengguna }}" @selected((string) old('id_anggota') === (string) $a->id_pengguna)>{{ $a->pengguna->nama }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="format" class="mb-1 block text-sm font-medium">Format</label>
            <select id="format" name="format" required class="{{ $kelas }}">
                <option value="pdf" @selected(old('format') === 'pdf')>PDF</option>
                <option value="xlsx" @selected(old('format') === 'xlsx')>Excel (.xlsx)</option>
            </select>
        </div>
        <div class="hidden sm:block"></div>
        <div>
            <label for="rentang_awal" class="mb-1 block text-sm font-medium">Tanggal awal <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="rentang_awal" type="date" name="rentang_awal" value="{{ old('rentang_awal') }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="rentang_akhir" class="mb-1 block text-sm font-medium">Tanggal akhir <span class="font-normal text-slate-500">(opsional)</span></label>
            <input id="rentang_akhir" type="date" name="rentang_akhir" value="{{ old('rentang_akhir') }}" class="{{ $kelas }}">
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
                const blok = document.getElementById('blok-anggota');
                const pilih = document.getElementById('id_anggota');
                function atur() {
                    const analitik = jenis.value === 'analitik_komunitas';
                    blok.classList.toggle('hidden', analitik);
                    pilih.disabled = analitik;   // input disabled tidak ikut terkirim
                    pilih.required = !analitik;
                }
                jenis.addEventListener('change', atur);
                atur();
            })();
        </script>
    @endif
@endsection