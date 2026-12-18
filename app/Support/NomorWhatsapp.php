<?php

namespace App\Support;

/**
 * Nomor WhatsApp disimpan dengan format 62xxxxxxxxxx (tanpa +, spasi, atau strip).
 * Masukan 08xx..., +62 8xx..., dan 62 8xx... dinormalkan ke format tersebut.
 */
class NomorWhatsapp
{
    public static function normalisasi(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor);

        if ($digit === '') {
            return '';
        }

        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        }

        return $digit;
    }

    public static function valid(?string $nomor): bool
    {
        return $nomor !== null && preg_match('/^62[0-9]{8,13}$/', $nomor) === 1;
    }

    public static function tautan(string $nomor, string $pesan): string
    {
        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
    }
}
