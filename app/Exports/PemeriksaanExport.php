<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Isi file Excel laporan pemeriksaan: satu baris per sesi, 11 parameter. */
class PemeriksaanExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private Collection $hasil)
    {
    }

    public function collection(): Collection
    {
        return $this->hasil;
    }

    public function headings(): array
    {
        $kepala = ['Tanggal'];
        foreach (config('pemeriksaan.parameter') as $m) {
            $kepala[] = "{$m['label']} ({$m['satuan']})";
        }

        return $kepala;
    }

    public function map($baris): array
    {
        $isi = [$baris->tanggal_pemeriksaan->format('Y-m-d')];
        foreach (array_keys(config('pemeriksaan.parameter')) as $kolom) {
            $isi[] = (float) $baris->{$kolom}; // angka asli, bukan teks, agar bisa dihitung di Excel
        }

        return $isi;
    }
}