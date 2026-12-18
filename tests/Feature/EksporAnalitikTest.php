<?php

namespace Tests\Feature;

use App\Exports\AnalitikExport;
use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class EksporAnalitikTest extends TestCase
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

    public function test_admin_mengunduh_analitik_pdf_dan_tercatat(): void
    {
        $admin = $this->buatAdmin();
        $this->hasil($admin, $this->buatAnggota($admin), '2026-01-01');

        $res = $this->actingAs($admin)->get('/ekspor/unduh?jenis=analitik_komunitas&format=pdf');

        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertDatabaseHas('laporan', [
            'id_pengguna' => $admin->id_pengguna, 'id_anggota' => null,
            'jenis_laporan' => 'analitik_komunitas', 'format' => 'pdf',
        ]);
    }

    public function test_analitik_excel_dua_sheet(): void
    {
        Excel::fake();
        $admin = $this->buatAdmin();
        $this->hasil($admin, $this->buatAnggota($admin), '2026-01-01');

        $this->actingAs($admin)->get('/ekspor/unduh?jenis=analitik_komunitas&format=xlsx')->assertOk();

        Excel::assertDownloaded(
            'laporan-analitik-komunitas-'.now()->format('Ymd').'.xlsx',
            fn (AnalitikExport $e) => count($e->sheets()) === 2,
        );
    }

    public function test_analitik_tanpa_data_menampilkan_peringatan(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);

        $this->actingAs($admin)->get('/ekspor/unduh?jenis=analitik_komunitas&format=pdf')->assertSessionHas('peringatan');
        $this->assertDatabaseCount('laporan', 0);
    }

    public function test_analitik_tidak_memuat_data_komunitas_lain(): void
    {
        Excel::fake();
        $a = $this->buatAdmin('a@test.id');
        $b = $this->buatAdmin('b@test.id');
        $this->hasil($b, $this->buatAnggota($b), '2026-01-01'); // hanya komunitas B yang punya data

        $this->actingAs($a)->get('/ekspor/unduh?jenis=analitik_komunitas&format=xlsx')->assertSessionHas('peringatan');
        Excel::assertNothingDownloaded();
    }

    public function test_rentang_tanggal_analitik_divalidasi(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/ekspor/unduh?jenis=analitik_komunitas&format=pdf&rentang_awal=2026-05-01&rentang_akhir=2026-01-01')
            ->assertSessionHasErrors('rentang_akhir');
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->buatAdmin())->get('/ekspor/unduh?jenis=lain&format=pdf')->assertSessionHasErrors('jenis');
    }

    public function test_anggota_tidak_bisa_memakai_jenis_analitik(): void
    {
        Excel::fake();
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $this->hasil($admin, $this->buatAnggota($admin), '2026-01-01'); // data orang lain; anggota ini kosong

        // jenis diabaikan → dianggap laporan pribadi → kosong
        $this->actingAs($anggota)->get('/ekspor/unduh?jenis=analitik_komunitas&format=xlsx')->assertSessionHas('peringatan');
        Excel::assertNothingDownloaded();
    }

    public function test_halaman_ekspor_admin_menampilkan_pilihan_analitik(): void
    {
        $this->actingAs($this->buatAdmin())->get('/ekspor')->assertOk()->assertSee('Analitik komunitas');
    }
}