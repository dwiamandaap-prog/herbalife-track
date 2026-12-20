@extends('layouts.app')
@section('judul', 'Target dan Rekomendasi - HerbaLife Track')

@php
    $kelas = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500';
    $namaParameter = ['berat_badan' => 'Berat badan (kg)', 'lemak_tubuh' => 'Lemak tubuh (%)'];
@endphp

@section('isi')
    <h1 class="mb-4 text-xl font-bold">Target dan Rekomendasi Olahraga</h1>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $terbaru ? '' : 'text-slate-300' }}">{{ $terbaru?->physique_rating ?? '—' }}</div>
            <div class="text-xs text-slate-500">Physique rating terkini</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $target ? '' : 'text-slate-300' }}">{{ $target?->physique_target ?? '—' }}</div>
            <div class="text-xs text-slate-500">Target</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $gap !== null ? '' : 'text-slate-300' }}">{{ $gap ?? '—' }}</div>
            <div class="text-xs text-slate-500">Selisih (gap)</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <div class="text-2xl font-bold {{ $persen !== null ? '' : 'text-slate-300' }}">{{ $persen !== null ? $persen.'%' : '—' }}</div>
            <div class="text-xs text-slate-500">Kedekatan dengan target</div>
        </div>
    </div>

    <section class="mt-4 max-w-3xl rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-2 text-base font-semibold">Pilih target physique rating</h2>

        @if ($errors->any())
            <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('target.simpan') }}" class="flex flex-wrap items-end gap-3" novalidate>
            @csrf
            <div class="min-w-40 flex-1">
                <label for="physique_target" class="mb-1 block text-sm font-medium">Target (1–9)</label>
                <select id="physique_target" name="physique_target" required class="{{ $kelas }}">
                    <option value="">Pilih…</option>
                    @foreach (range(1, 9) as $n)
                        <option value="{{ $n }}" @selected((string) old('physique_target', $target?->physique_target) === (string) $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan Target</button>
        </form>
        @include('target._panduan-rating', ['ratingSaatIni' => $terbaru?->physique_rating])
    </section>

    <section class="mt-4 max-w-2xl rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-2 text-base font-semibold">Progress menuju target</h2>

        @if ($persen !== null)
            <div class="h-4 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar"
                 aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kedekatan dengan target">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $persen }}%"></div>
            </div>
            <p class="mt-2 text-sm text-slate-600">
                Kondisi terkini (per {{ $terbaru->tanggal_pemeriksaan->format('d M Y') }}) berada {{ $persen }}% dekat dengan target.
                @if ($gap === 0) Target tercapai. @endif
            </p>
        @elseif (! $terbaru)
            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Belum ada data pemeriksaan. Progress akan tampil setelah admin menginput hasil pemeriksaan Anda.
            </div>
        @else
            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">Pilih target terlebih dahulu untuk melihat progress.</div>
        @endif
    </section>

    <section class="mt-4 max-w-2xl rounded-lg border border-slate-200 bg-white p-4">
        <h2 class="mb-2 text-base font-semibold">Rekomendasi olahraga</h2>

        <form method="POST" action="{{ route('target.rekomendasi') }}"
              onsubmit="const b=this.querySelector('button'); b.disabled=true; b.textContent='Memproses… mohon tunggu';">
            @csrf
            <button type="submit" class="rounded-md bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">Lihat Rekomendasi</button>
            <p class="mt-1 text-xs text-slate-500">Jika server analisis sedang tidak aktif, proses dapat memakan waktu hingga satu menit.</p>
        </form>

        @if ($rekomendasiTerbaru)
            @if ($basi)
                <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                    Rekomendasi di bawah dibuat dari pemeriksaan atau target sebelumnya. Klik <strong>Lihat Rekomendasi</strong> untuk memperbarui.
                </div>
            @endif
            <div class="mt-3 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm">
                <div class="text-xs text-emerald-800">Dibuat {{ $rekomendasiTerbaru->tanggal_dibuat->format('d M Y H:i') }} · Kategori {{ ucfirst($rekomendasiTerbaru->aturan->kategori_gap) }} · Gap {{ $rekomendasiTerbaru->gap_score }}</div>
                <div class="mt-1 font-semibold">{{ $rekomendasiTerbaru->aturan->jenis_olahraga }}</div>
                <div>{{ $rekomendasiTerbaru->aturan->porsi }}</div>
                <div class="mt-2 text-slate-700">{{ $rekomendasiTerbaru->alasan }}</div>
            </div>
        @else
            <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">Belum ada rekomendasi. Klik tombol di atas untuk membuatnya.</div>
        @endif

        <p class="mt-3 text-xs text-slate-500">Rekomendasi bersifat umum dan bukan saran medis.</p>
    </section>

    @if ($analisis)
        <section class="mt-4 max-w-2xl rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="mb-2 text-base font-semibold">Analisis tambahan</h2>

            @if ($analisis['perkiraan_rating'])
                @php $p = $analisis['perkiraan_rating']; @endphp
                <p class="mb-3 text-sm">
                    Perkiraan physique rating dari komposisi tubuh Anda: <strong>{{ $p['rating'] }}</strong>
                    (keyakinan {{ round($p['kepercayaan'] * 100) }}%), sedangkan yang tercatat: <strong>{{ $p['tercatat'] }}</strong>.
                </p>
            @endif

            @forelse ($analisis['proyeksi'] as $parameter => $tren)
                <h3 class="mt-3 text-sm font-semibold">Proyeksi {{ $namaParameter[$parameter] ?? $parameter }}</h3>
                <p class="text-xs text-slate-500">
                    Tren {{ $tren['arah'] }} ({{ $tren['perubahan_per_minggu'] > 0 ? '+' : '' }}{{ $tren['perubahan_per_minggu'] }} per minggu), dari {{ $tren['jumlah_titik'] }} pemeriksaan.
                </p>
                <div class="mt-1 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-xs uppercase text-slate-500"><tr><th class="py-1 pr-3">Perkiraan tanggal</th><th class="py-1 pr-3 text-right">Nilai</th><th class="py-1 text-right">Rentang 95%</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($tren['prediksi'] as $t)
                                <tr>
                                    <td class="whitespace-nowrap py-1 pr-3">{{ \Carbon\Carbon::parse($t['tanggal'])->format('d M Y') }}</td>
                                    <td class="py-1 pr-3 text-right tabular-nums">{{ $t['nilai'] }}</td>
                                    <td class="whitespace-nowrap py-1 text-right tabular-nums text-slate-500">{{ $t['batas_bawah'] }} – {{ $t['batas_atas'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="text-sm text-slate-500">Proyeksi tren membutuhkan minimal 3 data pemeriksaan.</p>
            @endforelse

            <p class="mt-3 text-xs text-slate-500">Proyeksi hanyalah perkiraan berdasarkan pola data Anda sebelumnya, bukan jaminan hasil.</p>
        </section>
    @endif

    <h2 class="mb-2 mt-6 max-w-2xl text-base font-semibold">Riwayat rekomendasi</h2>
    <div class="max-w-2xl overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2 text-right">Target</th><th class="px-3 py-2 text-right">Gap</th><th class="px-3 py-2">Kategori</th><th class="px-3 py-2">Perubahan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($riwayat as $baris)
                    @php $r = $baris['rekomendasi']; $d = $baris['perubahan']; @endphp
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2">{{ $r->tanggal_dibuat->format('d M Y') }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $r->target->physique_target }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $r->gap_score }}</td>
                        <td class="px-3 py-2">{{ ucfirst($r->aturan->kategori_gap) }}</td>
                        <td class="whitespace-nowrap px-3 py-2">
                            @if ($d === null) <span class="text-slate-400">—</span>
                            @elseif ($d > 0) <span class="text-emerald-700">Gap turun {{ $d }}</span>
                            @elseif ($d < 0) <span class="text-red-700">Gap naik {{ abs($d) }}</span>
                            @else <span class="text-slate-500">Tetap</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Belum ada riwayat rekomendasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection