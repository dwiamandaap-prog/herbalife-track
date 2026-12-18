<?php

namespace Tests\Feature;

use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RiwayatGrafikTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function hasil(Pengguna $admin, Pengguna $anggota, string $tanggal, array $ubah = []): HasilPemeriksaan
    {
        return HasilPemeriksaan::create(array_merge([
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'tanggal_pemeriksaan' => $tanggal, 'usia' => 30, 'tinggi_badan' => 165.5, 'berat_badan' => 70.0,
            'lemak_tubuh' => 25.0, 'kadar_air' => 50.0, 'massa_otot' => 35.0, 'physique_rating' => 5,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => 2.5, 'lemak_perut' => 8,
        ], $ubah));
    }

    // ---- Riwayat (FR-11) ----

    public function test_riwayat_urut_tanggal_terbaru_dan_hanya_milik_sendiri(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin, ['nama' => 'Saya Sendiri']);
        $lain = $this->buatAnggota($admin, ['nama' => 'Orang Lain']);
        $this->hasil($admin, $saya, '2026-01-01', ['berat_badan' => 71.1]);
        $this->hasil($admin, $saya, '2026-03-01', ['berat_badan' => 69.9]);
        $this->hasil($admin, $lain, '2026-02-01', ['berat_badan' => 99.9]);

        $res = $this->actingAs($saya)->get('/riwayat')->assertOk();

        $res->assertSee('69.9')->assertSee('71.1')->assertDontSee('99.9');
        $res->assertSeeInOrder(['01 Mar 2026', '01 Jan 2026']);
    }

    public function test_riwayat_tidak_menampilkan_data_terhapus_lunak(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01', ['berat_badan' => 77.7])->hapusLunak();

        $this->actingAs($saya)->get('/riwayat')->assertOk()->assertDontSee('77.7')->assertSee('Belum ada data');
    }

    // ---- Grafik (FR-12, FR-13) ----

    public function test_grafik_menampilkan_data_terurut_menurut_tanggal(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-03-01', ['berat_badan' => 68.0]);
        $this->hasil($admin, $saya, '2026-01-01', ['berat_badan' => 71.0]);

        $this->actingAs($saya)->get('/grafik')
            ->assertOk()
            ->assertViewHas('labels', ['01 Jan 2026', '01 Mar 2026'])
            ->assertViewHas('nilai', [71.0, 68.0]);
    }

    public function test_grafik_tidak_memuat_data_user_lain(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $lain = $this->buatAnggota($admin);
        $this->hasil($admin, $lain, '2026-01-01', ['berat_badan' => 99.0]);

        $this->actingAs($saya)->get('/grafik')->assertViewHas('belumAda', true)->assertViewHas('nilai', []);
    }

    public function test_grafik_memilih_parameter(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01', ['lemak_tubuh' => 22.5]);

        $this->actingAs($saya)->get('/grafik?parameter=lemak_tubuh')->assertViewHas('nilai', [22.5]);
        // parameter liar → kembali ke default
        $this->actingAs($saya)->get('/grafik?parameter=drop_table')->assertViewHas('pilihan', 'berat_badan');
    }

    public function test_filter_rentang_tanggal(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        foreach (['2026-01-01' => 70, '2026-02-01' => 69, '2026-03-01' => 68] as $t => $b) {
            $this->hasil($admin, $saya, $t, ['berat_badan' => $b]);
        }

        $this->actingAs($saya)->get('/grafik?tanggal_awal=2026-01-15&tanggal_akhir=2026-02-15')
            ->assertViewHas('nilai', [69.0])->assertViewHas('galat', null);
    }

    public function test_tanggal_awal_lebih_besar_dari_akhir_ditolak_dan_rentang_tidak_diterapkan(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01');

        $this->actingAs($saya)->get('/grafik?tanggal_awal=2026-05-01&tanggal_akhir=2026-01-01')
            ->assertSee('Tanggal awal tidak boleh lebih besar dari tanggal akhir')
            ->assertViewHas('nilai', [70.0]); // semua data tetap tampil
    }

    public function test_rentang_tanpa_data_menampilkan_grafik_kosong_dengan_pesan(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01');

        $this->actingAs($saya)->get('/grafik?tanggal_awal=2025-01-01&tanggal_akhir=2025-02-01')
            ->assertViewHas('kosong', true)->assertViewHas('belumAda', false)
            ->assertSee('Tidak ada data pada rentang tanggal yang dipilih');
    }

    public function test_belum_punya_data_menampilkan_pesan(): void
    {
        $saya = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($saya)->get('/grafik')->assertSee('Data belum tersedia');
    }

    public function test_format_tanggal_tidak_valid_tidak_menyebabkan_error(): void
    {
        $saya = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($saya)->get('/grafik?tanggal_awal=bukan-tanggal')->assertOk()->assertSee('Format tanggal tidak valid');
    }

    public function test_admin_tidak_bisa_membuka_halaman_riwayat_dan_grafik_anggota(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/riwayat')->assertForbidden();
        $this->actingAs($admin)->get('/grafik')->assertForbidden();
    }
}