<?php

namespace App\Http\Controllers;

use App\Models\HasilPemeriksaan;
use App\Models\Rekomendasi;
use App\Models\TargetBentukBadan;
use App\Services\RekomendasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** P-10 Target dan Rekomendasi: target (UC-17), rekomendasi (UC-18), progress (UC-19), riwayat (UC-20). */
class TargetController extends Controller
{
    public function __construct(private RekomendasiService $rekomendasi)
    {
    }

    public function index(Request $request): View
    {
        $id = $request->user()->id_pengguna; // hanya data milik sendiri (FR-05)

        $terbaru = HasilPemeriksaan::where('id_anggota', $id)
            ->orderByDesc('tanggal_pemeriksaan')->orderByDesc('id_pemeriksaan')
            ->first();
        $target = TargetBentukBadan::aktifDari($id);

        $rating = $terbaru?->physique_rating;
        $nilaiTarget = $target?->physique_target;
        $ada = $rating !== null && $nilaiTarget !== null;

        $daftar = Rekomendasi::riwayat($id, 10);
        $rekomendasiTerbaru = $daftar->first();

        return view('target.index', [
            'terbaru' => $terbaru,
            'target' => $target,
            'gap' => $ada ? TargetBentukBadan::gap($rating, $nilaiTarget) : null,
            'persen' => $ada ? TargetBentukBadan::kedekatan($rating, $nilaiTarget) : null,
            'rekomendasiTerbaru' => $rekomendasiTerbaru,
            // Rekomendasi tersimpan dibuat dari pemeriksaan/target yang kini sudah berbeda.
            'basi' => $rekomendasiTerbaru && $ada
                && ($rekomendasiTerbaru->id_pemeriksaan !== $terbaru->id_pemeriksaan
                    || $rekomendasiTerbaru->id_target !== $target->id_target),
            // perubahan > 0: gap mengecil (mendekati target) dibanding rekomendasi sebelumnya
            'riwayat' => $daftar->values()->map(fn ($r, $i) => [
                'rekomendasi' => $r,
                'perubahan' => isset($daftar[$i + 1]) ? $daftar[$i + 1]->gap_score - $r->gap_score : null,
            ]),
            'analisis' => session('analisis'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'physique_target' => ['required', 'integer', 'between:1,9'],
        ], [
            'physique_target.required' => 'Pilih target physique rating.',
            'physique_target.integer' => 'Target harus berupa angka 1 sampai 9.',
            'physique_target.between' => 'Target harus antara 1 dan 9.',
        ]);

        $id = $request->user()->id_pengguna;
        $nilai = (int) $data['physique_target'];

        if (TargetBentukBadan::aktifDari($id)?->physique_target === $nilai) {
            return redirect()->route('target.index')->with('peringatan', 'Target tersebut sudah aktif.');
        }

        TargetBentukBadan::aktifkan($id, $nilai);

        return redirect()->route('target.index')->with('status', "Target physique rating diatur ke {$nilai}.");
    }

    /** UC-18: dijalankan saat tombol diklik (bukan saat halaman dibuka) karena ML bisa lambat. */
    public function buatRekomendasi(Request $request): RedirectResponse
    {
        $hasil = $this->rekomendasi->buat($request->user());

        $penolakan = [
            'tanpa_pemeriksaan' => 'Rekomendasi belum dapat diberikan karena belum ada data pemeriksaan. Silakan hubungi admin.',
            'tanpa_target' => 'Pilih target physique rating terlebih dahulu sebelum melihat rekomendasi.',
            'tanpa_aturan' => 'Rekomendasi belum tersedia karena aturan rekomendasi belum diatur.',
        ];

        if ($hasil['status'] !== 'ok') {
            return redirect()->route('target.index')->with('peringatan', $penolakan[$hasil['status']]);
        }

        $tujuan = redirect()->route('target.index');

        if (! $hasil['ml']) {
            return $tujuan->with('peringatan', 'Rekomendasi dibuat dari aturan dasar karena layanan analisis sedang tidak tersedia. Coba lagi beberapa saat.');
        }

        return $tujuan->with('status', 'Rekomendasi berhasil dibuat.')->with('analisis', [
            'perkiraan_rating' => $hasil['perkiraan_rating'],
            'proyeksi' => $hasil['proyeksi'],
        ]);
    }
}