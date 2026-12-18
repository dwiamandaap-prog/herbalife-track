<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-12 Rekomendasi Anggota (UC-22, FR-26): admin hanya melihat, sebagai bahan pendampingan. */
class RekomendasiAnggotaController extends Controller
{
    public function index(Request $request): View
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        $anggota = Anggota::with('pengguna')
            ->where('id_komunitas', $komunitas->id_komunitas)
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
            ->values();

        $terbaru = Rekomendasi::terbaruPerAnggota($anggota->pluck('id_pengguna')->all());

        return view('admin.rekomendasi.index', [
            'daftar' => $anggota->map(fn ($a) => ['anggota' => $a, 'rekomendasi' => $terbaru->get($a->id_pengguna)]),
        ]);
    }
}