<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnggotaRequest;
use App\Models\Anggota;
use App\Models\Pengguna;
use App\Services\PasswordMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** UC-03 Kelola Akun Anggota (P-04) — FR-01, FR-02, FR-06, FR-07. */
class AnggotaController extends Controller
{
    public function __construct(private PasswordMailer $mailer)
    {
    }

    public function index(Request $request): View
    {
        $idKomunitas = $this->idKomunitas($request);

        $daftar = Anggota::with(['pengguna', 'periode'])
            ->where('id_komunitas', $idKomunitas)
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->pengguna->nama))
            ->values();

        $anggotaUbah = null;
        if ($request->filled('ubah')) {
            $anggotaUbah = $this->cariAnggota($request, (int) $request->query('ubah'));
        }

        return view('admin.anggota.index', compact('daftar', 'anggotaUbah'));
    }

    public function store(AnggotaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $idKomunitas = $this->idKomunitas($request);

        [$pengguna, $token] = DB::transaction(function () use ($data, $idKomunitas) {
            $pengguna = new Pengguna([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'peran' => 'anggota',
                'status_aktif' => true,
            ]);
            $token = $pengguna->buatTokenPassword();
            $pengguna->save();

            $anggota = Anggota::create([
                'id_pengguna' => $pengguna->id_pengguna,
                'id_komunitas' => $idKomunitas,
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'nomor_whatsapp' => $data['nomor_whatsapp'],
            ]);
            $anggota->mulaiPeriode();

            return [$pengguna, $token];
        });

        // UC-04: email dikirim setelah data tersimpan (alur eksepsi 6a bila gagal).
        if ($this->mailer->kirim($pengguna, $token)) {
            return redirect()->route('admin.anggota.index')
                ->with('status', "Anggota {$pengguna->nama} berhasil ditambahkan. Email pembuatan password telah dikirim.");
        }

        return redirect()->route('admin.anggota.index')
            ->with('peringatan', "Anggota {$pengguna->nama} tersimpan, tetapi email gagal dikirim. Gunakan tombol \"Kirim ulang tautan\".");
    }

    public function update(AnggotaRequest $request, int $anggota): RedirectResponse
    {
        $model = $this->cariAnggota($request, $anggota);
        $data = $request->validated();

        DB::transaction(function () use ($model, $data) {
            $model->pengguna->update(['nama' => $data['nama'], 'email' => $data['email']]);
            $model->update([
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'nomor_whatsapp' => $data['nomor_whatsapp'],
            ]);
        });

        return redirect()->route('admin.anggota.index')->with('status', 'Data anggota berhasil diperbarui.');
    }

    public function nonaktifkan(Request $request, int $anggota): RedirectResponse
    {
        $model = $this->cariAnggota($request, $anggota);
        DB::transaction(function () use ($model) {
            $model->pengguna->nonaktifkan();
            $model->akhiriPeriode();
        });

        // Putuskan sesi yang masih aktif; riwayat pemeriksaan tidak disentuh (FR-07).
        DB::table('sessions')->where('user_id', $model->id_pengguna)->delete();

        return redirect()->route('admin.anggota.index')
            ->with('status', "Akun {$model->pengguna->nama} dinonaktifkan. Riwayat pemeriksaan tetap tersimpan.");
    }

        /** Anggota yang pernah keluar bergabung kembali: akun aktif lagi dan periode baru dimulai. */
    public function aktifkan(Request $request, int $anggota): RedirectResponse
    {
        $model = $this->cariAnggota($request, $anggota);
        $pengguna = $model->pengguna;

        if ($pengguna->status_aktif) {
            return redirect()->route('admin.anggota.index')->with('peringatan', 'Akun tersebut sudah aktif.');
        }

        DB::transaction(function () use ($model, $pengguna) {
            $pengguna->aktifkan();
            $model->mulaiPeriode();
        });

        $pesan = "Akun {$pengguna->nama} diaktifkan kembali. Periode keanggotaan baru dimulai hari ini.";
        if ($pengguna->fresh()->statusAkun() === 'menunggu_password') {
            $pesan .= ' Akun ini belum pernah membuat password; gunakan "Kirim ulang tautan".';
        }

        return redirect()->route('admin.anggota.index')->with('status', $pesan);
    }

    /** SM-02: tautan kedaluwarsa / email gagal → admin mengirim ulang tautan. */
    public function kirimUlang(Request $request, int $anggota): RedirectResponse
    {
        $model = $this->cariAnggota($request, $anggota);
        $pengguna = $model->pengguna;

        if ($pengguna->statusAkun() !== 'menunggu_password') {
            return redirect()->route('admin.anggota.index')
                ->with('peringatan', 'Tautan hanya dapat dikirim ulang untuk akun yang menunggu pembuatan password.');
        }

        $token = $pengguna->buatTokenPassword();
        $pengguna->save();

        return $this->mailer->kirim($pengguna, $token)
            ? redirect()->route('admin.anggota.index')->with('status', 'Tautan pembuatan password telah dikirim ulang.')
            : redirect()->route('admin.anggota.index')->with('peringatan', 'Email gagal dikirim. Coba lagi beberapa saat.');
    }

    // --- Pembatasan: admin hanya mengelola komunitasnya sendiri (FR-05) -----

    private function idKomunitas(Request $request): int
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        return $komunitas->id_komunitas;
    }

    private function cariAnggota(Request $request, int $idPengguna): Anggota
    {
        return Anggota::with('pengguna')
            ->where('id_komunitas', $this->idKomunitas($request))
            ->findOrFail($idPengguna);
    }
}
