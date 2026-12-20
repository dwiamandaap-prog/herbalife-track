<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Komunitas;
use App\Models\Pengguna;
use App\Models\TargetBentukBadan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DATA UJI untuk pengujian beban k6: 10 anggota (uji01@k6.test ... uji10@k6.test) masing-masing
 * dengan 52 pemeriksaan mingguan (1 tahun) dan satu target. JANGAN dijalankan di basis data produksi
 * yang berisi data asli; hapus kembali dengan HapusDataUjiK6Seeder.
 *
 * Di lingkungan APP_ENV=production seeder ini menolak berjalan kecuali IZINKAN_DATA_UJI=1.
 */
class DataUjiK6Seeder extends Seeder
{
    public const JUMLAH = 10;
    public const PEKAN = 52;
    public const PASSWORD = 'PasswordUji123';

    public function run(): void
    {
        if (app()->environment('production') && ! env('IZINKAN_DATA_UJI')) {
            $this->command->error('Ditolak: APP_ENV=production. Isi variabel IZINKAN_DATA_UJI=1 bila memang sengaja.');

            return;
        }

        $komunitas = Komunitas::first();
        if (! $komunitas) {
            $this->command->error('Belum ada komunitas. Jalankan DatabaseSeeder lebih dulu.');

            return;
        }

        for ($i = 1; $i <= self::JUMLAH; $i++) {
            $email = sprintf('uji%02d@k6.test', $i);
            if (Pengguna::where('email', $email)->exists()) {
                continue;
            }

            $pengguna = Pengguna::create([
                'nama' => sprintf('Anggota Uji %02d', $i),
                'email' => $email,
                'password_hash' => self::PASSWORD, // di-hash otomatis oleh cast model
                'peran' => 'anggota',
                'status_aktif' => true,
            ]);

            $anggota = Anggota::create([
                'id_pengguna' => $pengguna->id_pengguna,
                'id_komunitas' => $komunitas->id_komunitas,
                'tanggal_lahir' => '1995-05-10',
                'jenis_kelamin' => $i % 2 === 0 ? 'L' : 'P',
                'nomor_whatsapp' => sprintf('62812000000%02d', $i),
            ]);
            $anggota->mulaiPeriode();

            mt_srand($i); // data acak yang sama setiap dijalankan
            $baris = [];
            for ($w = 0; $w < self::PEKAN; $w++) {
                $baris[] = [
                    'id_anggota' => $pengguna->id_pengguna,
                    'id_admin' => $komunitas->id_admin,
                    'tanggal_pemeriksaan' => now()->subWeeks(self::PEKAN - 1 - $w)->toDateString(),
                    'usia' => 30,
                    'tinggi_badan' => 165.0,
                    'berat_badan' => round(80 - $w * 0.1 + mt_rand(-5, 5) / 10, 1),
                    'lemak_tubuh' => round(30 - $w * 0.08 + mt_rand(-3, 3) / 10, 1),
                    'kadar_air' => round(50 + mt_rand(-10, 10) / 10, 1),
                    'massa_otot' => round(33 + $w * 0.05 + mt_rand(-3, 3) / 10, 1),
                    'physique_rating' => max(1, min(9, (int) round(2 + $w / 12 + mt_rand(-1, 1)))),
                    'kalori_istirahat' => 1500 + mt_rand(-50, 50),
                    'usia_metabolisme' => 30,
                    'massa_tulang' => 2.5,
                    'lemak_perut' => 8,
                ];
            }
            DB::table('hasil_pemeriksaan')->insert($baris);

            TargetBentukBadan::aktifkan($pengguna->id_pengguna, 7);
        }

        $this->command->info(self::JUMLAH.' anggota uji siap. Login: uji01@k6.test ... uji10@k6.test, password '.self::PASSWORD);
    }
}