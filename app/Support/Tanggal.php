<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Tanggal
{
    /** Contoh: "Sabtu, 19 Desember 2026". */
    public static function panjang(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('l, j F Y');
    }

    /** Nama hari (Indonesia/Inggris) → nomor hari ISO (Senin=1 … Minggu=7). */
    public static function nomorHari(string $nama): ?int
    {
        $peta = [
            'senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, "jum'at" => 5,
            'sabtu' => 6, 'minggu' => 7, 'ahad' => 7,
            'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5,
            'saturday' => 6, 'sunday' => 7,
        ];

        return $peta[mb_strtolower(trim($nama))] ?? null;
    }
}