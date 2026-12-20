<?php

namespace App\Services;

use App\Exports\LembarExport;
use App\Models\Anggota;
use App\Models\HasilPemeriksaan;
use Illuminate\Support\Collection;

/** Pengambilan, pengurutan, dan pemetaan hasil pemeriksaan banyak anggota (halaman admin dan ekspor). */
class LaporanPemeriksaanService
{
    /** Kolom yang boleh dipakai untuk mengurutkan: nama, tanggal, dan 11 parameter pemeriksaan. */
    public function kolomUrut(): array
    {
        return array_merge(['nama', 'tanggal_pemeriksaan'], array_keys(config('pemeriksaan.parameter')));
    }

    /**
     * Hasil pemeriksaan (yang belum dihapus) anggota komunitas, urut tanggal naik.
     * $idAnggota kosong = semua anggota komunitas. Tiap baris diberi atribut sementara nama_anggota dan nama_urut.
     */
    public function ambil(int $idKomunitas, array $idAnggota, ?string $awal, ?string $akhir): Collection
    {
        $anggota = Anggota::with('pengguna')
            ->where('id_komunitas', $idKomunitas)
            ->when($idAnggota, fn ($q) => $q->whereIn('id_pengguna', $idAnggota))
            ->get()
            ->keyBy('id_pengguna');

        if ($anggota->isEmpty()) {
            return collect();
        }

        return HasilPemeriksaan::whereIn('id_anggota', $anggota->keys()->all())
            ->when($awal, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '>=', $v))
            ->when($akhir, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '<=', $v))
            ->orderBy('tanggal_pemeriksaan')->orderBy('id_pemeriksaan')
            ->get()
            ->each(function ($h) use ($anggota) {
                $nama = $anggota[$h->id_anggota]->pengguna->nama;
                $h->setAttribute('nama_anggota', $nama);
                $h->setAttribute('nama_urut', mb_strtolower($nama));
            });
    }

    /** Urutkan menurut kolom; bila nilainya sama: tanggal terbaru dulu, lalu nama A-Z. */
    public function urutkan(Collection $hasil, string $kolom, string $arah): Collection
    {
        $nilai = fn ($h) => match ($kolom) {
            'nama' => $h->nama_urut,
            'tanggal_pemeriksaan' => $h->tanggal_pemeriksaan->timestamp,
            default => (float) $h->{$kolom},
        };

        return $hasil->sort(function ($a, $b) use ($nilai, $arah) {
            $c = $nilai($a) <=> $nilai($b);
            if ($arah === 'desc') {
                $c = -$c;
            }
            if ($c === 0) {
                $c = $b->tanggal_pemeriksaan->timestamp <=> $a->tanggal_pemeriksaan->timestamp;
            }

            return $c !== 0 ? $c : strcmp($a->nama_urut, $b->nama_urut);
        })->values();
    }

    /** Kelompok per anggota (urut nama): [['nama' => ..., 'hasil' => Collection], ...]. */
    public function kelompokkan(Collection $hasil): Collection
    {
        return $hasil->groupBy('id_anggota')
            ->map(fn ($baris) => ['nama' => $baris->first()->nama_anggota, 'hasil' => $baris->values()])
            ->sortBy(fn ($k) => mb_strtolower($k['nama']))
            ->values();
    }

    public function kepala(bool $denganNama): array
    {
        $kepala = $denganNama ? ['Nama', 'Tanggal'] : ['Tanggal'];
        foreach (config('pemeriksaan.parameter') as $m) {
            $kepala[] = "{$m['label']} ({$m['satuan']})";
        }

        return $kepala;
    }

    public function baris(HasilPemeriksaan $h, bool $denganNama): array
    {
        $isi = $denganNama ? [$h->nama_anggota, $h->tanggal_pemeriksaan->format('Y-m-d')] : [$h->tanggal_pemeriksaan->format('Y-m-d')];
        foreach (array_keys(config('pemeriksaan.parameter')) as $kolom) {
            $isi[] = (float) $h->{$kolom}; // angka asli agar bisa diurutkan dan dihitung di Excel
        }

        return $isi;
    }

    /** Satu sheet Excel per anggota; nama sheet unik, tanpa karakter terlarang, maksimal 31 karakter. */
    public function lembarPerAnggota(Collection $hasil): array
    {
        $dipakai = [];
        $lembar = [];

        foreach ($this->kelompokkan($hasil) as $k) {
            $dasar = trim(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $k['nama']), 0, 25)) ?: 'Anggota';
            $judul = $dasar;
            for ($n = 2; in_array(mb_strtolower($judul), $dipakai, true); $n++) {
                $judul = "{$dasar} ({$n})";
            }
            $dipakai[] = mb_strtolower($judul);

            $lembar[] = new LembarExport(
                $judul,
                $this->kepala(false),
                $k['hasil']->map(fn ($h) => $this->baris($h, false))->all(),
            );
        }

        return $lembar;
    }
}