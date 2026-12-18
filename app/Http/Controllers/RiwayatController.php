<?php

namespace App\Http\Controllers;

use App\Models\HasilPemeriksaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-08 Riwayat Pemeriksaan (UC-07, FR-11): hanya data milik user yang login. */
class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $riwayat = HasilPemeriksaan::where('id_anggota', $request->user()->id_pengguna)
            ->orderByDesc('tanggal_pemeriksaan')
            ->orderByDesc('id_pemeriksaan')
            ->get();

        return view('anggota.riwayat', [
            'riwayat' => $riwayat,
            'parameter' => config('pemeriksaan.parameter'),
        ]);
    }
}