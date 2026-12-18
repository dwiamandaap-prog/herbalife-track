<?php

namespace Tests\Feature;

use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PemeriksaanTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function data(Pengguna $anggota, array $ubah = []): array
    {
        return array_merge([
            'id_anggota' => $anggota->id_pengguna,
            'tanggal_pemeriksaan' => now()->subDay()->toDateString(),
            'usia' => 30, 'tinggi_badan' => '165.5', 'berat_badan' => '70.2', 'lemak_tubuh' => '25.4',
            'kadar_air' => '50.1', 'massa_otot' => '35.0', 'physique_rating' => 5,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => '2.5', 'lemak_perut' => 8,
        ], $ubah);
    }

    private function buatHasil(Pengguna $admin, Pengguna $anggota, array $ubah = []): HasilPemeriksaan
    {
        $d = $this->data($anggota, $ubah);
        $d['id_admin'] = $admin->id_pengguna;

        return HasilPemeriksaan::create($d);
    }

    public function test_admin_menyimpan_hasil_pemeriksaan(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota))
            ->assertRedirect(route('admin.pemeriksaan.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('hasil_pemeriksaan', [
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'berat_badan' => 70.2, 'physique_rating' => 5, 'status_hapus' => 0,
        ]);
    }

    public function test_koma_desimal_diterima(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota, ['berat_badan' => '70,5']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('hasil_pemeriksaan', ['berat_badan' => 70.5]);
    }

    public function test_nilai_di_luar_rentang_ditolak_dan_tidak_tersimpan(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $kasus = [
            'lemak_tubuh' => '-5',        // lemak negatif (contoh dokumen)
            'physique_rating' => 10,      // di luar 1-9
            'physique_rating ' => 0,
            'berat_badan' => '5',
            'lemak_perut' => 100,
            'kalori_istirahat' => 'abc',
            'tinggi_badan' => '165.55',   // 2 angka desimal
        ];

        foreach ($kasus as $kolom => $nilai) {
            $kolom = trim($kolom);
            $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota, [$kolom => $nilai]))
                ->assertSessionHasErrors($kolom);
        }

        $this->assertDatabaseCount('hasil_pemeriksaan', 0);
    }

    public function test_batas_rentang_inklusif(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota, ['physique_rating' => 1]))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota, ['physique_rating' => 9]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('hasil_pemeriksaan', 2);
    }

    public function test_semua_parameter_wajib_diisi(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/pemeriksaan', [])
            ->assertSessionHasErrors(array_merge(['id_anggota', 'tanggal_pemeriksaan'], array_keys(config('pemeriksaan.parameter'))));
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota, ['tanggal_pemeriksaan' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal_pemeriksaan');
    }

    public function test_anggota_nonaktif_tidak_bisa_dipilih(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin, ['status_aktif' => false]);

        $this->actingAs($admin)->post('/admin/pemeriksaan', $this->data($anggota))->assertSessionHasErrors('id_anggota');
    }

    public function test_anggota_komunitas_lain_tidak_bisa_dipilih(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $anggotaB = $this->buatAnggota($adminB);

        $this->actingAs($adminA)->post('/admin/pemeriksaan', $this->data($anggotaB))->assertSessionHasErrors('id_anggota');
    }

    public function test_admin_mengubah_data_pemeriksaan(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $hasil = $this->buatHasil($admin, $anggota);

        $this->actingAs($admin)->put("/admin/pemeriksaan/{$hasil->id_pemeriksaan}", $this->data($anggota, ['berat_badan' => '68.0']))
            ->assertRedirect(route('admin.pemeriksaan.index'));

        $this->assertEquals(68.0, (float) $hasil->fresh()->berat_badan);
    }

    public function test_ubah_tidak_dapat_memindahkan_ke_anggota_lain(): void
    {
        $admin = $this->buatAdmin();
        $a = $this->buatAnggota($admin);
        $b = $this->buatAnggota($admin);
        $hasil = $this->buatHasil($admin, $a);

        $this->actingAs($admin)->put("/admin/pemeriksaan/{$hasil->id_pemeriksaan}", $this->data($b));

        $this->assertSame($a->id_pengguna, $hasil->fresh()->id_anggota);
    }

    public function test_ubah_dengan_nilai_tidak_valid_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $hasil = $this->buatHasil($admin, $anggota);

        $this->actingAs($admin)->put("/admin/pemeriksaan/{$hasil->id_pemeriksaan}", $this->data($anggota, ['lemak_tubuh' => '-1']))
            ->assertSessionHasErrors('lemak_tubuh');
        $this->assertEquals(25.4, (float) $hasil->fresh()->lemak_tubuh);
    }

    public function test_hapus_adalah_soft_delete(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $hasil = $this->buatHasil($admin, $anggota);

        $this->actingAs($admin)->delete("/admin/pemeriksaan/{$hasil->id_pemeriksaan}")
            ->assertRedirect(route('admin.pemeriksaan.index'));

        // tetap ada di basis data, tetapi tersembunyi dari query biasa
        $this->assertDatabaseHas('hasil_pemeriksaan', ['id_pemeriksaan' => $hasil->id_pemeriksaan, 'status_hapus' => 1]);
        $this->assertNull(HasilPemeriksaan::find($hasil->id_pemeriksaan));
        $this->assertNotNull(HasilPemeriksaan::termasukDihapus()->find($hasil->id_pemeriksaan));
        $this->assertSame(0, HasilPemeriksaan::where('id_anggota', $anggota->id_pengguna)->count());
    }

    public function test_data_terhapus_tidak_tampil_di_halaman_admin(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin, ['nama' => 'Siti Hapus']);
        $hasil = $this->buatHasil($admin, $anggota);
        $hasil->hapusLunak();

        $this->actingAs($admin)->get('/admin/pemeriksaan')->assertOk()->assertDontSee('Siti Hapus</td>', false);
    }

    public function test_admin_tidak_bisa_mengubah_atau_menghapus_data_komunitas_lain(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $anggotaB = $this->buatAnggota($adminB);
        $hasilB = $this->buatHasil($adminB, $anggotaB);

        $this->actingAs($adminA)->put("/admin/pemeriksaan/{$hasilB->id_pemeriksaan}", $this->data($anggotaB))->assertNotFound();
        $this->actingAs($adminA)->delete("/admin/pemeriksaan/{$hasilB->id_pemeriksaan}")->assertNotFound();
        $this->assertNotNull(HasilPemeriksaan::find($hasilB->id_pemeriksaan));
    }

    public function test_anggota_tidak_bisa_mengakses_input_pemeriksaan(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($anggota)->get('/admin/pemeriksaan')->assertForbidden();
        $this->actingAs($anggota)->post('/admin/pemeriksaan', $this->data($anggota))->assertForbidden();
    }

    public function test_halaman_menampilkan_formulir_ubah(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $hasil = $this->buatHasil($admin, $anggota);

        $this->actingAs($admin)->get("/admin/pemeriksaan?ubah={$hasil->id_pemeriksaan}")
            ->assertOk()->assertSee('Ubah Data Pemeriksaan')->assertSee('70.2');
    }
}