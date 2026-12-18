<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Laporan analitik komunitas: sheet 1 pemeriksaan terakhir per anggota, sheet 2 rata-rata per tanggal. */
class AnalitikExport implements WithMultipleSheets
{
    public function __construct(private Collection $terbaru, private Collection $tren)
    {
    }

    public function sheets(): array
    {
        $parameter = config('pemeriksaan.parameter');
        $label = array_map(fn ($m) => "{$m['label']} ({$m['satuan']})", array_values($parameter));
        $kolom = array_keys($parameter);

        $anggota = $this->terbaru->map(function ($h) use ($kolom) {
            $baris = [$h->anggota->pengguna->nama, $h->tanggal_pemeriksaan->format('Y-m-d')];
            foreach ($kolom as $k) {
                $baris[] = (float) $h->{$k};
            }

            return $baris;
        })->all();

        $rata = $this->tren->map(fn ($t) => array_merge(
            [$t['tanggal']->format('Y-m-d'), $t['jumlah']],
            array_values($t['rata']),
        ))->all();

        return [
            new LembarExport('Pemeriksaan Terakhir', array_merge(['Nama', 'Tanggal'], $label), $anggota),
            new LembarExport('Rata-rata per Tanggal', array_merge(['Tanggal', 'Jumlah data'], $label), $rata),
        ];
    }
}