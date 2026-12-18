<?php

namespace App\Http\Controllers;

use App\Models\HasilPemeriksaan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-09 Grafik Tren (UC-08) dan filter rentang tanggal (UC-09) — FR-12, FR-13. */
class GrafikController extends Controller
{
    public function index(Request $request): View
    {
        $parameter = config('pemeriksaan.parameter');
        $idAnggota = $request->user()->id_pengguna; // hanya data milik sendiri (FR-05)

        $pilihan = $request->query('parameter', 'berat_badan');
        if (! array_key_exists($pilihan, $parameter)) {
            $pilihan = 'berat_badan';
        }

        $galat = null;
        $awal = $this->tanggal($request->query('tanggal_awal'), $galat);
        $akhir = $this->tanggal($request->query('tanggal_akhir'), $galat);

        // Alur eksepsi 3b: tanggal awal lebih akhir dari tanggal akhir → rentang tidak diterapkan.
        if ($awal && $akhir && $awal->gt($akhir)) {
            $galat = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir. Rentang tidak diterapkan.';
            $awal = $akhir = null;
        }

        $dasar = HasilPemeriksaan::where('id_anggota', $idAnggota);

        // Alur eksepsi 2a: belum punya data sama sekali.
        $belumAda = ! (clone $dasar)->exists();

        $data = (clone $dasar)
            ->when($awal, fn ($q) => $q->whereDate('tanggal_pemeriksaan', '>=', $awal))
            ->when($akhir, fn ($q) => $q->whereDate('tanggal_pemeriksaan', '<=', $akhir))
            ->orderBy('tanggal_pemeriksaan')->orderBy('id_pemeriksaan')
            ->get();

        return view('grafik.index', [
            'parameter' => $parameter,
            'pilihan' => $pilihan,
            'tanggalAwal' => $awal?->toDateString(),
            'tanggalAkhir' => $akhir?->toDateString(),
            'galat' => $galat,
            'belumAda' => $belumAda,
            'kosong' => ! $belumAda && $data->isEmpty(), // alur eksepsi 3c
            'labels' => $data->map(fn ($h) => $h->tanggal_pemeriksaan->format('d M Y'))->all(),
            'nilai' => $data->map(fn ($h) => (float) $h->{$pilihan})->all(),
        ]);
    }

    private function tanggal(?string $nilai, ?string &$galat): ?Carbon
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        try {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $nilai);
            if ($tanggal === false || $tanggal->format('Y-m-d') !== $nilai) {
                throw new \InvalidArgumentException;
            }

            return $tanggal;
        } catch (\Throwable) {
            $galat = 'Format tanggal tidak valid. Rentang tidak diterapkan.';

            return null;
        }
    }
}