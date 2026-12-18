<?php

namespace Tests\Feature;

use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class EksporTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function hasil(Pengguna $admin, Pengguna $anggota, string $tanggal): void
    {
        HasilPemeriksaan::create([
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'tanggal_pemeriksaan' => $tanggal, 'usia' => 30, 'tinggi_badan' => 165.5, 'berat_badan' => 70.0,
            'lemak_tubuh' => 25.0, 'kadar_air' => 50.0, 'massa_otot' => 35.0, 'physique_rating' => 5,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => 2.5, 'lemak_perut' => 8,
        ]);
    }

    public function test_user_mengunduh_laporan_pdf_pribadi_dan_tercatat(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01');

        $res = $this->actingAs($saya)->get('/ekspor/unduh?format=pdf');

        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertDatabaseHas('laporan', [
            'id_pengguna' => $saya->id_pengguna, 'jenis_laporan' => 'pemeriksaan_pribadi', 'format' => 'pdf',
        ]);
    }

    public function test_user_mengunduh_excel(): void
    {
        Excel::fake();
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin, ['nama' => 'Siti Aminah']);
        $this->hasil($admin, $saya, '2026-01-01');

        $this->actingAs($saya)->get('/ekspor/unduh?format=xlsx')->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-siti-aminah-'.now()->format('Ymd').'.xlsx');
    }

    public function test_user_tidak_bisa_mengekspor_data_orang_lain_lewat_id_anggota(): void
    {
        Excel::fake();
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $lain = $this->buatAnggota($admin);
        $this->hasil($admin, $lain, '2026-01-01'); // saya sendiri tidak punya data

        // id_anggota diabaikan → yang diekspor tetap milik sendiri → kosong
        $this->actingAs($saya)->get("/ekspor/unduh?format=xlsx&id_anggota={$lain->id_pengguna}")
            ->assertSessionHas('peringatan');
        Excel::assertNothingDownloaded();
    }

    public function test_tanpa_data_menampilkan_peringatan_dan_tidak_dicatat(): void
    {
        $saya = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($saya)->get('/ekspor/unduh?format=pdf')->assertSessionHas('peringatan');
        $this->assertDatabaseCount('laporan', 0);
    }

    public function test_rentang_tanggal_diterapkan_dan_divalidasi(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01');

        $this->actingAs($saya)->get('/ekspor/unduh?format=pdf&rentang_awal=2026-05-01&rentang_akhir=2026-01-01')
            ->assertSessionHasErrors('rentang_akhir');
        $this->actingAs($saya)->get('/ekspor/unduh?format=pdf&rentang_awal=2027-01-01&rentang_akhir=2027-02-01')
            ->assertSessionHas('peringatan');
    }

    public function test_format_tidak_valid_ditolak(): void
    {
        $saya = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($saya)->get('/ekspor/unduh?format=docx')->assertSessionHasErrors('format');
    }

    public function test_admin_mengekspor_laporan_anggotanya(): void
    {
        Excel::fake();
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin, ['nama' => 'Budi']);
        $this->hasil($admin, $anggota, '2026-01-01');

        $this->actingAs($admin)->get("/ekspor/unduh?format=xlsx&id_anggota={$anggota->id_pengguna}")->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-budi-'.now()->format('Ymd').'.xlsx');
        $this->assertDatabaseHas('laporan', [
            'id_pengguna' => $admin->id_pengguna, 'id_anggota' => $anggota->id_pengguna, 'jenis_laporan' => 'pemeriksaan_anggota',
        ]);
    }

    public function test_admin_wajib_memilih_anggota_dan_tidak_bisa_memilih_komunitas_lain(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $anggotaB = $this->buatAnggota($adminB);
        $this->hasil($adminB, $anggotaB, '2026-01-01');

        $this->actingAs($adminA)->get('/ekspor/unduh?format=pdf')->assertSessionHasErrors('id_anggota');
        $this->actingAs($adminA)->get("/ekspor/unduh?format=pdf&id_anggota={$anggotaB->id_pengguna}")
            ->assertSessionHasErrors('id_anggota');
    }

    public function test_data_terhapus_lunak_tidak_ikut_diekspor(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $this->hasil($admin, $saya, '2026-01-01');
        HasilPemeriksaan::where('id_anggota', $saya->id_pengguna)->first()->hapusLunak();

        $this->actingAs($saya)->get('/ekspor/unduh?format=pdf')->assertSessionHas('peringatan');
    }

    public function test_tamu_tidak_bisa_mengekspor(): void
    {
        $this->get('/ekspor/unduh?format=pdf')->assertRedirect(route('login'));
    }

    public function test_halaman_ekspor_terbuka_untuk_admin_dan_anggota(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);

        $this->actingAs($admin)->get('/ekspor')->assertOk()->assertSee('Pemeriksaan anggota');
        $this->actingAs($saya)->get('/ekspor')->assertOk()->assertSee('Pemeriksaan pribadi');
    }
}