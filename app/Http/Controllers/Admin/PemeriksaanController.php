<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PemeriksaanRequest;
use App\Models\Anggota;
use App\Models\HasilPemeriksaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** UC-06 Kelola Data Pemeriksaan (P-05) — FR-08, FR-09, FR-10 (SD-03). */
class PemeriksaanController extends Controller
{
    public function index(Request $request): View
    {
        $idKomunitas = $this->idKomunitas($request);

        $anggotaPilihan = Anggota::with('pengguna')
            ->where('id_komunitas', $idKomunitas)
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
            ->values();

        $terbaru = HasilPemeriksaan::with('anggota.pengguna')
            ->whereHas('anggota', fn ($q) => $q->where('id_komunitas', $idKomunitas))
            ->orderByDesc('tanggal_pemeriksaan')
            ->orderByDesc('id_pemeriksaan')
            ->limit(20)
            ->get();

        $ubah = $request->filled('ubah')
            ? $this->cari($request, (int) $request->query('ubah'))
            : null;

        return view('admin.pemeriksaan.index', [
            'anggotaPilihan' => $anggotaPilihan,
            'terbaru' => $terbaru,
            'ubah' => $ubah,
            'parameter' => config('pemeriksaan.parameter'),
        ]);
    }

    public function store(PemeriksaanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            HasilPemeriksaan::create($data + ['id_admin' => $request->user()->id_pengguna]);
        } catch (Throwable $e) {
            // Alur eksepsi 7a: gagal simpan, isian formulir dipertahankan.
            report($e);

            return back()->withInput()->with('peringatan', 'Data gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->route('admin.pemeriksaan.index')
            ->with('status', 'Hasil pemeriksaan berhasil disimpan.');
    }

    public function update(PemeriksaanRequest $request, int $pemeriksaan): RedirectResponse
    {
        $model = $this->cari($request, $pemeriksaan);

        try {
            $model->update($request->validated());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('peringatan', 'Data gagal diperbarui. Silakan coba lagi.');
        }

        return redirect()->route('admin.pemeriksaan.index')
            ->with('status', 'Hasil pemeriksaan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $pemeriksaan): RedirectResponse
    {
        $this->cari($request, $pemeriksaan)->hapusLunak();

        return redirect()->route('admin.pemeriksaan.index')
            ->with('status', 'Data pemeriksaan dihapus dari riwayat dan grafik. Data tetap tersimpan di sistem.');
    }

    // --- Pembatasan komunitas (FR-05) -----------------------------------------

    private function idKomunitas(Request $request): int
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        return $komunitas->id_komunitas;
    }

    private function cari(Request $request, int $id): HasilPemeriksaan
    {
        return HasilPemeriksaan::with('anggota.pengguna')
            ->whereHas('anggota', fn ($q) => $q->where('id_komunitas', $this->idKomunitas($request)))
            ->findOrFail($id);
    }
}