<?php

namespace Tests\Concerns;

use App\Models\Anggota;
use App\Models\Komunitas;
use App\Models\Pengguna;

trait MembuatData
{
    protected function buatAdmin(string $email = 'admin@test.id'): Pengguna
    {
        $admin = Pengguna::create([
            'nama' => 'Admin Uji', 'email' => $email, 'password_hash' => 'Rahasia123',
            'peran' => 'admin', 'status_aktif' => true,
        ]);

        Komunitas::create([
            'nama_komunitas' => 'Komunitas Uji', 'id_admin' => $admin->id_pengguna,
            'hari_default' => 'Sabtu', 'jam_default' => '06:00:00', 'lokasi' => 'Lapangan',
        ]);

        return $admin->fresh();
    }

    protected function buatAnggota(Pengguna $admin, array $ubah = [], ?string $password = 'Rahasia123'): Pengguna
    {
        static $urut = 0;
        $urut++;

        $pengguna = Pengguna::create(array_merge([
            'nama' => "Anggota $urut", 'email' => "anggota$urut@test.id", 'password_hash' => $password,
            'peran' => 'anggota', 'status_aktif' => true,
        ], $ubah));

        Anggota::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_komunitas' => $admin->komunitasDikelola->id_komunitas,
            'tanggal_lahir' => '1995-05-10', 'jenis_kelamin' => 'P', 'nomor_whatsapp' => '6281234567890',
        ]);

        return $pengguna->fresh();
    }

    protected function dataAnggotaBaru(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso', 'email' => 'budi@test.id', 'nomor_whatsapp' => '081234567890',
            'tanggal_lahir' => '1990-01-15', 'jenis_kelamin' => 'L',
        ], $ubah);
    }
}
