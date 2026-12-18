<?php

namespace Database\Seeders;

use App\Models\Komunitas;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Satu admin (supervisor) + satu komunitas + dua template pesan bawaan.
 * Kredensial admin dibaca dari .env (ADMIN_EMAIL, ADMIN_PASSWORD, dll).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Pengguna::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@herbalife-track.test')],
            [
                'nama' => env('ADMIN_NAMA', 'Supervisor Herbalife'),
                'password_hash' => env('ADMIN_PASSWORD', 'GantiPassword123'),
                'peran' => 'admin',
                'status_aktif' => true,
            ],
        );

        $komunitas = Komunitas::firstOrCreate(
            ['id_admin' => $admin->id_pengguna],
            [
                'nama_komunitas' => env('KOMUNITAS_NAMA', 'Komunitas Olahraga Herbalife'),
                'hari_default' => env('KOMUNITAS_HARI', 'Sabtu'),
                'jam_default' => env('KOMUNITAS_JAM', '06:00:00'),
                'lokasi' => env('KOMUNITAS_LOKASI', 'Lapangan komunitas'),
            ],
        );

        $templates = [
            'H-1' => 'Halo {nama}, besok ({tanggal}) pukul {waktu} ada pemeriksaan komposisi tubuh di {lokasi}. Mohon hadir tepat waktu ya.',
            'HARI-H' => 'Halo {nama}, hari ini ({tanggal}) pukul {waktu} pemeriksaan komposisi tubuh di {lokasi}. Sampai jumpa!',
        ];

        foreach ($templates as $jenis => $isi) {
            DB::table('template_pesan')->updateOrInsert(
                ['id_komunitas' => $komunitas->id_komunitas, 'jenis' => $jenis],
                ['isi_template' => $isi, 'diperbarui_pada' => now()],
            );
        }
                $this->call(AturanRekomendasiSeeder::class);
    }
}
