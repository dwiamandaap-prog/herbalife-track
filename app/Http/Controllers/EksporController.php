<?php

namespace App\Http\Controllers;

use App\Exports\AnalitikExport;
use App\Exports\LembarExport;
use App\Exports\PemeriksaanBanyakExport;
use App\Exports\PemeriksaanExport;
use App\Models\Anggota;
use App\Models\HasilPemeriksaan;
use App\Models\Komunitas;
use App\Models\Laporan;
use App\Services\AnalitikService;
use App\Services\LaporanPemeriksaanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

/**
 * P-11 Ekspor Laporan — UC-10 s.d. UC-13; FR-14, FR-27.
 * User: laporan pemeriksaan pribadi. Admin: pemeriksaan satu/beberapa/semua anggota
 * (per anggota atau gabungan satu tabel) atau analitik komunitas.
 */
class EksporController extends Controller
{
    public function __construct(private AnalitikService $analitik, private LaporanPemeriksaanService $laporan)
    {
    }

    public function index(Request $request): View
    {
        $pengguna = $request->user();

        $daftarAnggota = $pengguna->adalahAdmin()
            ? Anggota::with('pengguna')
                ->where('id_komunitas', $this->komunitas($request)->id_komunitas)
                ->get()
                ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
                ->values()
            : collect();

        return view('ekspor.index', ['daftarAnggota' => $daftarAnggota]);
    }

    public function unduh(Request $request)
    {
        $admin = $request->user()->adalahAdmin();
        $analitik = $admin && $request->input('jenis') === 'analitik_komunitas';

        if ($admin && ! $analitik) {
            // Terima id_anggota tunggal (tautan lama) maupun larik; kosong = semua anggota.
            $request->merge(['id_anggota' => array_values(array_filter((array) $request->input('id_anggota')))]);
        }

        $aturan = [
            'format' => ['required', Rule::in(['pdf', 'xlsx'])],
            'rentang_awal' => ['nullable', 'date_format:Y-m-d'],
            'rentang_akhir' => ['nullable', 'date_format:Y-m-d'],
        ];
        if ($request->filled('rentang_awal') && $request->filled('rentang_akhir')) {
            $aturan['rentang_akhir'][] = 'after_or_equal:rentang_awal';
        }
        if ($admin) {
            $aturan['jenis'] = ['nullable', Rule::in(['pemeriksaan_anggota', 'analitik_komunitas'])];
            if (! $analitik) {
                $aturan['susunan'] = ['nullable', Rule::in(['per_anggota', 'gabungan'])];
                $aturan['id_anggota'] = ['nullable', 'array'];
                // Admin hanya boleh mengekspor anggota komunitasnya sendiri.
                $aturan['id_anggota.*'] = ['integer', Rule::exists('anggota', 'id_pengguna')
                    ->where('id_komunitas', $this->komunitas($request)->id_komunitas)];
            }
        }

        $data = $request->validate($aturan, [
            'format.required' => 'Pilih format PDF atau Excel.',
            'format.in' => 'Format tidak valid.',
            'jenis.in' => 'Jenis laporan tidak valid.',
            'susunan.in' => 'Susunan laporan tidak valid.',
            'id_anggota.array' => 'Pilihan anggota tidak valid.',
            'id_anggota.*.exists' => 'Anggota tidak ditemukan.',
            'id_anggota.*.integer' => 'Anggota tidak ditemukan.',
            'rentang_awal.date_format' => 'Format tanggal awal tidak valid.',
            'rentang_akhir.date_format' => 'Format tanggal akhir tidak valid.',
            'rentang_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        if ($analitik) {
            return $this->unduhAnalitik($request, $data);
        }

        if (! $admin) {
            return $this->unduhSatu($request, $data, $request->user()->id_pengguna, false);
        }

        $ids = array_map('intval', $data['id_anggota'] ?? []);
        $gabungan = ($data['susunan'] ?? 'per_anggota') === 'gabungan';

        // Tepat satu anggota dengan susunan per anggota: laporan perorangan seperti biasa.
        if (count($ids) === 1 && ! $gabungan) {
            return $this->unduhSatu($request, $data, $ids[0], true);
        }

        return $this->unduhBanyak($request, $data, $ids, $gabungan);
    }

    /** UC-11 (pribadi) dan UC-12 (satu anggota oleh admin). */
    private function unduhSatu(Request $request, array $data, int $idAnggota, bool $admin)
    {
        $pengguna = $request->user();
        $anggota = Anggota::with('pengguna')->findOrFail($idAnggota);

        $hasil = HasilPemeriksaan::where('id_anggota', $idAnggota)
            ->when($data['rentang_awal'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '>=', $v))
            ->when($data['rentang_akhir'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '<=', $v))
            ->orderBy('tanggal_pemeriksaan')->orderBy('id_pemeriksaan')
            ->get();

        if ($hasil->isEmpty()) {
            return back()->withInput()->with('peringatan', 'Tidak ada data pemeriksaan pada rentang yang dipilih.');
        }

        $this->catat($pengguna->id_pengguna, $admin ? $idAnggota : null,
            $admin ? 'pemeriksaan_anggota' : 'pemeriksaan_pribadi', $data);

        $nama = 'laporan-pemeriksaan-'.Str::slug($anggota->pengguna->nama).'-'.now()->format('Ymd');

        if ($data['format'] === 'pdf') {
            return Pdf::loadView('laporan.pemeriksaan-pdf', [
                'anggota' => $anggota,
                'hasil' => $hasil,
                'parameter' => config('pemeriksaan.parameter'),
                'awal' => $data['rentang_awal'] ?? null,
                'akhir' => $data['rentang_akhir'] ?? null,
            ])->setPaper('a4', 'landscape')->download("$nama.pdf");
        }

        return Excel::download(new PemeriksaanExport($hasil), "$nama.xlsx");
    }

    /**
     * Admin: beberapa atau semua anggota sekaligus.
     * Per anggota  : PDF satu bagian (halaman baru) per anggota / Excel satu sheet per anggota.
     * Gabungan     : satu tabel berkolom Nama, diurutkan physique rating tertinggi.
     */
    private function unduhBanyak(Request $request, array $data, array $ids, bool $gabungan)
    {
        $komunitas = $this->komunitas($request);
        $awal = $data['rentang_awal'] ?? null;
        $akhir = $data['rentang_akhir'] ?? null;

        $hasil = $this->laporan->ambil($komunitas->id_komunitas, $ids, $awal, $akhir);

        if ($hasil->isEmpty()) {
            return back()->withInput()->with('peringatan', 'Tidak ada data pemeriksaan pada rentang yang dipilih.');
        }

        $this->catat($request->user()->id_pengguna, count($ids) === 1 ? $ids[0] : null, 'pemeriksaan_anggota', $data);

        $nama = 'laporan-pemeriksaan-'.($gabungan ? 'gabungan' : 'per-anggota').'-'.now()->format('Ymd');
        $parameter = config('pemeriksaan.parameter');

        if ($gabungan) {
            $urut = $this->laporan->urutkan($hasil, 'physique_rating', 'desc');

            if ($data['format'] === 'pdf') {
                return Pdf::loadView('laporan.pemeriksaan-gabungan-pdf', [
                    'komunitas' => $komunitas, 'hasil' => $urut, 'parameter' => $parameter, 'awal' => $awal, 'akhir' => $akhir,
                    'jumlahAnggota' => $hasil->pluck('id_anggota')->unique()->count(),
                ])->setPaper('a4', 'landscape')->download("$nama.pdf");
            }

            return Excel::download(new LembarExport(
                'Gabungan', $this->laporan->kepala(true),
                $urut->map(fn ($h) => $this->laporan->baris($h, true))->all(),
            ), "$nama.xlsx");
        }

        if ($data['format'] === 'pdf') {
            return Pdf::loadView('laporan.pemeriksaan-banyak-pdf', [
                'komunitas' => $komunitas, 'kelompok' => $this->laporan->kelompokkan($hasil),
                'parameter' => $parameter, 'awal' => $awal, 'akhir' => $akhir,
            ])->setPaper('a4', 'landscape')->download("$nama.pdf");
        }

        return Excel::download(new PemeriksaanBanyakExport($this->laporan->lembarPerAnggota($hasil)), "$nama.xlsx");
    }

    /** UC-13 Ekspor Laporan Analitik Komunitas (FR-27). */
    private function unduhAnalitik(Request $request, array $data)
    {
        $komunitas = $this->komunitas($request);
        $awal = $data['rentang_awal'] ?? null;
        $akhir = $data['rentang_akhir'] ?? null;

        $terbaru = $this->analitik->terbaruPerAnggota($komunitas, $awal, $akhir)
            ->sortBy(fn ($h) => mb_strtolower($h->anggota->pengguna->nama))
            ->values();

        if ($terbaru->isEmpty()) {
            return back()->withInput()->with('peringatan', 'Tidak ada data pemeriksaan pada rentang yang dipilih.');
        }

        $tren = $this->analitik->rataRataPerTanggal($komunitas, $awal, $akhir);

        $this->catat($request->user()->id_pengguna, null, 'analitik_komunitas', $data);

        $nama = 'laporan-analitik-komunitas-'.now()->format('Ymd');

        if ($data['format'] === 'pdf') {
            return Pdf::loadView('laporan.analitik-pdf', [
                'komunitas' => $komunitas,
                'terbaru' => $terbaru,
                'tren' => $tren,
                'parameter' => config('pemeriksaan.parameter'),
                'jumlahAnggota' => $terbaru->count(),
                'awal' => $awal,
                'akhir' => $akhir,
            ])->setPaper('a4', 'landscape')->download("$nama.pdf");
        }

        return Excel::download(new AnalitikExport($terbaru, $tren), "$nama.xlsx");
    }

    private function catat(int $idPengguna, ?int $idAnggota, string $jenis, array $data): void
    {
        Laporan::create([
            'id_pengguna' => $idPengguna,
            'id_anggota' => $idAnggota,
            'jenis_laporan' => $jenis,
            'format' => $data['format'],
            'rentang_awal' => $data['rentang_awal'] ?? null,
            'rentang_akhir' => $data['rentang_akhir'] ?? null,
            'tanggal_dibuat' => now(),
        ]);
    }

    private function komunitas(Request $request): Komunitas
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        return $komunitas;
    }
}