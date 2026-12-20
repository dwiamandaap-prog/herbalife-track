<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Services\LaporanPemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin melihat hasil pemeriksaan anggota (tanpa mengubahnya), dengan filter, pengurutan, dan tautan ke ekspor. */
class HasilPemeriksaanController extends Controller
{
    private const PER_HALAMAN = 50;

    public function index(Request $request, LaporanPemeriksaanService $layanan): View
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        $request->merge(['id_anggota' => array_values(array_filter((array) $request->input('id_anggota')))]);

        $aturan = [
            'id_anggota' => ['nullable', 'array'],
            'id_anggota.*' => ['integer', Rule::exists('anggota', 'id_pengguna')->where('id_komunitas', $komunitas->id_komunitas)],
            'rentang_awal' => ['nullable', 'date_format:Y-m-d'],
            'rentang_akhir' => ['nullable', 'date_format:Y-m-d'],
            'urut' => ['nullable', Rule::in($layanan->kolomUrut())],
            'arah' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
        if ($request->filled('rentang_awal') && $request->filled('rentang_akhir')) {
            $aturan['rentang_akhir'][] = 'after_or_equal:rentang_awal';
        }

        $data = $request->validate($aturan, [
            'id_anggota.*.exists' => 'Anggota tidak ditemukan.',
            'rentang_awal.date_format' => 'Format tanggal awal tidak valid.',
            'rentang_akhir.date_format' => 'Format tanggal akhir tidak valid.',
            'rentang_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'urut.in' => 'Kolom pengurutan tidak valid.',
            'arah.in' => 'Arah pengurutan tidak valid.',
        ]);

        $dipilih = array_map('intval', $data['id_anggota'] ?? []);
        $awal = $data['rentang_awal'] ?? null;
        $akhir = $data['rentang_akhir'] ?? null;
        $urut = $data['urut'] ?? 'tanggal_pemeriksaan';
        $arah = $data['arah'] ?? 'desc';

        $hasil = $layanan->ambil($komunitas->id_komunitas, $dipilih, $awal, $akhir);
        $terurut = $layanan->urutkan($hasil, $urut, $arah);

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $baris = new LengthAwarePaginator(
            $terurut->forPage($halaman, self::PER_HALAMAN)->values(),
            $terurut->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $daftarAnggota = Anggota::with('pengguna')
            ->where('id_komunitas', $komunitas->id_komunitas)
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
            ->values();

        return view('admin.hasil.index', [
            'baris' => $baris,
            'jumlahAnggota' => $hasil->pluck('id_anggota')->unique()->count(),
            'daftarAnggota' => $daftarAnggota,
            'dipilih' => $dipilih,
            'awal' => $awal,
            'akhir' => $akhir,
            'urut' => $urut,
            'arah' => $arah,
            'parameter' => config('pemeriksaan.parameter'),
            // Ekspor memakai filter yang sama dengan yang sedang dilihat.
            'tautanEkspor' => route('ekspor.index', array_filter([
                'jenis' => 'pemeriksaan_anggota',
                'id_anggota' => $dipilih,
                'rentang_awal' => $awal,
                'rentang_akhir' => $akhir,
            ])),
        ]);
    }
}