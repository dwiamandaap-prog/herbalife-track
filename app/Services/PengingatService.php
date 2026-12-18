<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\JadwalPemeriksaan;
use App\Models\Komunitas;
use App\Models\PengingatJadwal;
use App\Models\TemplatePesan;
use App\Support\Tanggal;
use Illuminate\Support\Collection;

class PengingatService
{
    /**
     * Daftar penerima untuk satu sesi dan jenis pengingat. Baris dibuat bila belum ada
     * (status awal belum_dikirim); baris yang sudah ada dibiarkan agar status tidak hilang.
     * Hanya anggota aktif yang ditampilkan.
     */
    public function susunDaftar(Komunitas $komunitas, JadwalPemeriksaan $jadwal, string $jenis): Collection
    {
        $template = TemplatePesan::untuk($komunitas->id_komunitas, $jenis);

        $anggota = Anggota::with('pengguna')
            ->where('id_komunitas', $komunitas->id_komunitas)
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))
            ->get();

        foreach ($anggota as $a) {
            PengingatJadwal::firstOrCreate(
                ['id_jadwal' => $jadwal->id_jadwal, 'id_anggota' => $a->id_pengguna, 'jenis' => $jenis],
                [
                    'id_template' => $template->id_template,
                    'isi_pesan' => $this->renderPesan($template, $a, $jadwal, $komunitas),
                    'status_kirim' => 'belum_dikirim',
                ],
            );
        }

        return PengingatJadwal::with('anggota.pengguna')
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('jenis', $jenis)
            ->whereIn('id_anggota', $anggota->pluck('id_pengguna'))
            ->get()
            ->sortBy(fn ($p) => mb_strtolower($p->anggota->pengguna->nama))
            ->values();
    }

    /** UC-23: pesan yang belum dikirim ikut berubah mengikuti template baru. */
    public function perbaruiSetelahTemplateDiubah(Komunitas $komunitas, TemplatePesan $template): int
    {
        $daftar = PengingatJadwal::with(['jadwal', 'anggota.pengguna'])
            ->where('id_template', $template->id_template)
            ->where('status_kirim', 'belum_dikirim')
            ->whereHas('jadwal', fn ($q) => $q->whereDate('tanggal', '>=', today()))
            ->get();

        foreach ($daftar as $p) {
            $p->update(['isi_pesan' => $this->renderPesan($template, $p->anggota, $p->jadwal, $komunitas)]);
        }

        return $daftar->count();
    }

    /**
     * UC-14 / SM-01: jadwal diubah → pengingat yang sudah dikirim atau dilewati kembali
     * ke belum_dikirim, dan semua pesan disusun ulang dari jadwal terbaru.
     * Mengembalikan jumlah pengingat yang direset.
     */
    public function sinkronkanSetelahJadwalBerubah(Komunitas $komunitas, JadwalPemeriksaan $jadwal): int
    {
        $direset = 0;

        $daftar = $jadwal->pengingat()->with(['anggota.pengguna', 'template'])->get();
        foreach ($daftar as $p) {
            if (in_array($p->status_kirim, ['sudah_dikirim', 'dilewati'], true)) {
                $p->resetBelumDikirim();
                $direset++;
            }

            if ($p->status_kirim === 'belum_dikirim') {
                $p->update(['isi_pesan' => $this->renderPesan($p->template, $p->anggota, $jadwal, $komunitas)]);
            }
        }

        return $direset;
    }

    /**
     * SM-01: tanggal jadwal terlewat dan belum terkirim → kedaluwarsa.
     * Dijalankan saat halaman dibuka (tanpa penjadwal harian). sudah_dikirim tidak berubah.
     */
    public function kedaluwarsakan(int $idKomunitas): void
    {
        PengingatJadwal::whereIn('status_kirim', ['belum_dikirim', 'dilewati'])
            ->whereHas('jadwal', fn ($q) => $q->where('id_komunitas', $idKomunitas)->whereDate('tanggal', '<', today()))
            ->update(['status_kirim' => 'kedaluwarsa', 'waktu_status' => now()]);
    }

    private function renderPesan(TemplatePesan $template, Anggota $anggota, JadwalPemeriksaan $jadwal, Komunitas $komunitas): string
    {
        return $template->render([
            'nama' => $anggota->pengguna->nama,
            'tanggal' => Tanggal::panjang($jadwal->tanggal),
            'waktu' => $jadwal->waktuTampil(),
            'lokasi' => $jadwal->lokasi ?: $komunitas->lokasi,
        ]);
    }
}