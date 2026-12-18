<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPemeriksaan;
use App\Models\Komunitas;
use App\Models\PengingatJadwal;
use App\Models\TemplatePesan;
use App\Services\JadwalService;
use App\Services\PengingatService;
use App\Support\Tanggal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** P-07 Pengingat WhatsApp — UC-16, UC-23, UC-24; FR-17, FR-18, FR-28, FR-29. */
class PengingatController extends Controller
{
    private const JENIS = ['H-1', 'HARI-H'];

    public function __construct(private JadwalService $jadwal, private PengingatService $pengingat)
    {
    }

    public function index(Request $request): View
    {
        $komunitas = $this->komunitas($request);

        $this->jadwal->pastikanJadwalDefault($komunitas);
        $this->pengingat->kedaluwarsakan($komunitas->id_komunitas);

        $jenis = $request->query('jenis');
        if (! in_array($jenis, self::JENIS, true)) {
            // Tanpa pilihan: bila hari ini ada sesi → Hari-H, selain itu H-1.
            $jenis = $this->jadwalPada($komunitas, today()) ? 'HARI-H' : 'H-1';
        }

        $tanggalTarget = $jenis === 'H-1' ? today()->addDay() : today();
        $jadwal = $this->jadwalPada($komunitas, $tanggalTarget);

        return view('admin.pengingat.index', [
            'jenis' => $jenis,
            'tanggalTargetTeks' => Tanggal::panjang($tanggalTarget),
            'jadwal' => $jadwal,
            'template' => TemplatePesan::untuk($komunitas->id_komunitas, $jenis),
            'daftar' => $jadwal ? $this->pengingat->susunDaftar($komunitas, $jadwal, $jenis) : collect(),
            'lokasi' => $jadwal ? ($jadwal->lokasi ?: $komunitas->lokasi) : null,
            'tanggalJadwalTeks' => $jadwal ? Tanggal::panjang($jadwal->tanggal) : null,
        ]);
    }

    /** UC-23 Kelola Template Pesan Pengingat. */
    public function simpanTemplate(Request $request): RedirectResponse
    {
        $komunitas = $this->komunitas($request);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(self::JENIS)],
            'isi_template' => ['required', 'string'],
        ], [
            'isi_template.required' => 'Isi template wajib diisi.',
        ]);

        if ($galat = TemplatePesan::galatIsi($data['isi_template'])) {
            throw ValidationException::withMessages(['isi_template' => $galat])
                ->redirectTo(route('admin.pengingat.index', ['jenis' => $data['jenis']]));
        }

        $template = TemplatePesan::untuk($komunitas->id_komunitas, $data['jenis']);
        $template->ubahIsi($data['isi_template']);
        $diperbarui = $this->pengingat->perbaruiSetelahTemplateDiubah($komunitas, $template);

        return redirect()->route('admin.pengingat.index', ['jenis' => $data['jenis']])
            ->with('status', "Template disimpan. {$diperbarui} pesan yang belum dikirim diperbarui.");
    }

    /** UC-24: catat status Sudah dikirim. */
    public function terkirim(Request $request, int $pengingat): RedirectResponse
    {
        return $this->ubahStatus($request, $pengingat, fn (PengingatJadwal $p) => $p->tandaiTerkirim($request->user()), 'ditandai Sudah dikirim');
    }

    /** UC-16 alur alternatif 7a: anggota dilewati. */
    public function lewati(Request $request, int $pengingat): RedirectResponse
    {
        return $this->ubahStatus($request, $pengingat, fn (PengingatJadwal $p) => $p->tandaiDilewati($request->user()), 'ditandai Dilewati');
    }

    private function ubahStatus(Request $request, int $id, callable $aksi, string $teks): RedirectResponse
    {
        $komunitas = $this->komunitas($request);
        $this->pengingat->kedaluwarsakan($komunitas->id_komunitas); // status terbaru sebelum diubah

        $p = PengingatJadwal::with('anggota.pengguna')
            ->whereHas('jadwal', fn ($q) => $q->where('id_komunitas', $komunitas->id_komunitas))
            ->findOrFail($id);

        $berhasil = $aksi($p);
        $tujuan = redirect()->route('admin.pengingat.index', ['jenis' => $p->jenis]);

        return $berhasil
            ? $tujuan->with('status', "Pengingat untuk {$p->anggota->pengguna->nama} {$teks}.")
            : $tujuan->with('peringatan', 'Status pengingat ini tidak dapat diubah (sudah dikirim atau kedaluwarsa).');
    }

    private function jadwalPada(Komunitas $komunitas, CarbonInterface $tanggal): ?JadwalPemeriksaan
    {
        return JadwalPemeriksaan::where('id_komunitas', $komunitas->id_komunitas)
            ->whereDate('tanggal', $tanggal)
            ->orderBy('waktu')
            ->first();
    }

    private function komunitas(Request $request): Komunitas
    {
        $komunitas = $request->user()->komunitasDikelola;
        abort_if(! $komunitas, 403, 'Akun admin belum terhubung dengan komunitas.');

        return $komunitas;
    }
}