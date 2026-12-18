<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPemeriksaan;
use App\Models\Komunitas;
use App\Services\JadwalService;
use App\Services\PengingatService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-06 Jadwal Pemeriksaan — UC-14, UC-15; FR-15, FR-16, FR-19. */
class JadwalController extends Controller
{
    public function __construct(private JadwalService $jadwal, private PengingatService $pengingat)
    {
    }

    public function index(Request $request): View
    {
        $komunitas = $this->komunitas($request);

        $this->jadwal->pastikanJadwalDefault($komunitas);
        $this->pengingat->kedaluwarsakan($komunitas->id_komunitas);

        $daftar = $this->jadwal->mendatang($komunitas);
        $ubah = $request->filled('ubah')
            ? $daftar->firstWhere('id_jadwal', (int) $request->query('ubah')) ?? abort(404)
            : null;

        return view('admin.jadwal.index', compact('komunitas', 'daftar', 'ubah'));
    }

    public function update(Request $request, int $jadwal): RedirectResponse
    {
        $komunitas = $this->komunitas($request);
        $model = JadwalPemeriksaan::where('id_komunitas', $komunitas->id_komunitas)->findOrFail($jadwal);

        abort_if($model->tanggal->lt(today()), 404); // sesi yang sudah lewat tidak dapat diubah

        $data = $request->validate([
            'tanggal' => [
                'bail', 'required', 'date_format:Y-m-d',
                function ($atribut, $nilai, $gagal) use ($komunitas, $model) {
                    if (Carbon::createFromFormat('!Y-m-d', $nilai)->lt(today())) {
                        $gagal('Tanggal jadwal tidak boleh sebelum hari ini.');
                    }
                    $bentrok = JadwalPemeriksaan::where('id_komunitas', $komunitas->id_komunitas)
                        ->where('id_jadwal', '!=', $model->id_jadwal)
                        ->whereDate('tanggal', $nilai)
                        ->exists();
                    if ($bentrok) {
                        $gagal('Sudah ada jadwal pemeriksaan pada tanggal tersebut.');
                    }
                },
            ],
            'waktu' => ['required', 'date_format:H:i'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'waktu.required' => 'Waktu wajib diisi.',
            'waktu.date_format' => 'Format waktu tidak valid (contoh: 06:00).',
        ]);

        $direset = $this->jadwal->perbarui($komunitas, $model, $data['tanggal'], $data['waktu']);

        $pesan = 'Jadwal berhasil diubah.';
        if ($direset > 0) {
            $pesan .= " {$direset} pengingat yang sudah dikirim atau dilewati dikembalikan ke status Belum dikirim.";
        }

        return redirect()->route('admin.jadwal.index')->with('status', $pesan);
    }

    private function komunitas(Request $request): Komunitas
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        return $komunitas;
    }
}