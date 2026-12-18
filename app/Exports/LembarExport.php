<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Satu sheet Excel generik: judul, baris kepala, dan isi. */
class LembarExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(private string $judul, private array $kepala, private array $baris)
    {
    }

    public function array(): array
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return $this->kepala;
    }

    public function title(): string
    {
        return $this->judul;
    }
}