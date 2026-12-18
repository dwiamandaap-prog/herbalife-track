<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Aturan CONTOH yang bersifat umum (bukan saran medis). Rentang gap 0-8 harus tertutup penuh.
 * Klien dapat mengubah isinya langsung di tabel aturan_rekomendasi.
 */
class AturanRekomendasiSeeder extends Seeder
{
    public function run(): void
    {
        $aturan = [
            ['tercapai', 0, 0, 'Pemeliharaan: kardio ringan dan latihan beban ringan', '2-3 kali/minggu, 30 menit'],
            ['kecil', 1, 2, 'Kardio intensitas sedang dan latihan beban dasar', '3 kali/minggu, 30-45 menit'],
            ['sedang', 3, 4, 'Kardio terstruktur dan latihan beban seluruh tubuh', '4 kali/minggu, 45 menit'],
            ['besar', 5, 8, 'Program bertahap: kardio ringan-sedang dan latihan beban, mulai dari beban ringan', '4-5 kali/minggu, 45-60 menit, naikkan bertahap'],
        ];

        foreach ($aturan as [$kategori, $min, $max, $jenis, $porsi]) {
            DB::table('aturan_rekomendasi')->updateOrInsert(
                ['kategori_gap' => $kategori],
                ['gap_min' => $min, 'gap_max' => $max, 'jenis_olahraga' => $jenis, 'porsi' => $porsi],
            );
        }
    }
}