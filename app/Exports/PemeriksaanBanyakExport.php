<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Excel dengan satu sheet per anggota. */
class PemeriksaanBanyakExport implements WithMultipleSheets
{
    /** @param LembarExport[] $lembar */
    public function __construct(private array $lembar)
    {
    }

    public function sheets(): array
    {
        return $this->lembar;
    }
}