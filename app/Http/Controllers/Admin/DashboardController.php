<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Services\AnalitikService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-03 Dashboard Admin (UC-21, FR-25): kartu ringkasan, tren rata-rata komunitas, ringkasan anggota. */
class DashboardController extends Controller
{
    public function __construct(private AnalitikService $analitik)
    {
    }

    public function index(Request $request): View
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        $parameter = config('pemeriksaan.parameter');
        $pilihan = $request->query('parameter', 'berat_badan');
        if (! array_key_exists($pilihan, $parameter)) {
            $pilihan = 'berat_badan';
        }

        $anggota = Anggota::with('pengguna')
            ->where('id_komunitas', $komunitas->id_komunitas)
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
            ->values();

        $terbaru = $this->analitik->terbaruPerAnggota($komunitas);
        $tren = $this->analitik->rataRataPerTanggal($komunitas);

        return view('admin.dashboard', [
            'komunitas' => $komunitas,
            'parameter' => $parameter,
            'pilihan' => $pilihan,
            'ringkasan' => $this->analitik->ringkasan($anggota->count(), $terbaru),
            'daftar' => $anggota->map(fn ($a) => ['anggota' => $a, 'hasil' => $terbaru->get($a->id_pengguna)]),
            'labels' => $tren->map(fn ($t) => $t['tanggal']->format('d M Y'))->all(),
            'nilai' => $tren->map(fn ($t) => $t['rata'][$pilihan])->all(),
        ]);
    }
}