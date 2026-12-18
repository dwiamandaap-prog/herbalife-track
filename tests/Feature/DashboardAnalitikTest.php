<?php

namespace Tests\Feature;

use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use App\Services\AnalitikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class DashboardAnalitikTest extends TestCase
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

    /** NFR-01: agregat sama dengan hitungan manual pada 10 data uji (5 anggota × 2 pemeriksaan). */
    public function test_rata_rata_memakai_pemeriksaan_terakhir_tiap_anggota(): void
    {
        $admin = $this->buatAdmin();
        $lama = [100, 100, 100, 100, 100];      // pemeriksaan lama: harus diabaikan
        $berat = [70, 80, 60, 90, 100];         // terakhir → rata-rata 80.0
        $lemak = [20, 25, 30, 22, 18];          // terakhir → rata-rata 23.0

        foreach (range(0, 4) as $i) {
            $a = $this->buatAnggota($admin);
            $this->hasil($admin, $a, '2026-01-01', ['berat_badan' => $lama[$i], 'lemak_tubuh' => 50]);
            $this->hasil($admin, $a, '2026-02-01', ['berat_badan' => $berat[$i], 'lemak_tubuh' => $lemak[$i]]);
        }

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => $r['anggota_aktif'] === 5
                && $r['rata_berat'] === 80.0 && $r['rata_lemak'] === 23.0
                && $r['terakhir']->toDateString() === '2026-02-01');
    }

    public function test_agregat_mengabaikan_nonaktif_terhapus_dan_komunitas_lain(): void
    {
        $admin = $this->buatAdmin('a@test.id');
        $lain = $this->buatAdmin('b@test.id');
        $aktif = $this->buatAnggota($admin);
        $nonaktif = $this->buatAnggota($admin, ['status_aktif' => false]);
        $komunitasLain = $this->buatAnggota($lain);

        $this->hasil($admin, $aktif, '2026-02-01', ['berat_badan' => 70]);
        $this->hasil($admin, $nonaktif, '2026-02-01', ['berat_badan' => 200]);
        $this->hasil($lain, $komunitasLain, '2026-02-01', ['berat_badan' => 300]);
        $this->hasil($admin, $aktif, '2026-03-01', ['berat_badan' => 999])->hapusLunak();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertViewHas('ringkasan', fn ($r) => $r['anggota_aktif'] === 1 && $r['rata_berat'] === 70.0);
    }

    public function test_tren_rata_rata_per_tanggal(): void
    {
        $admin = $this->buatAdmin();
        $a = $this->buatAnggota($admin);
        $b = $this->buatAnggota($admin);
        $this->hasil($admin, $a, '2026-01-01', ['berat_badan' => 70]);
        $this->hasil($admin, $b, '2026-01-01', ['berat_badan' => 80]);
        $this->hasil($admin, $a, '2026-02-01', ['berat_badan' => 68]);
        $this->hasil($admin, $b, '2026-02-01', ['berat_badan' => 78]);

        $this->actingAs($admin)->get('/admin/dashboard?parameter=berat_badan')->assertOk()
            ->assertViewHas('labels', ['01 Jan 2026', '01 Feb 2026'])
            ->assertViewHas('nilai', [75.0, 73.0]);
    }

    public function test_parameter_liar_kembali_ke_default(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/admin/dashboard?parameter=drop_table')->assertViewHas('pilihan', 'berat_badan');
    }

    public function test_tabel_ringkasan_memuat_anggota_tanpa_data(): void
    {
        $admin = $this->buatAdmin();
        $ada = $this->buatAnggota($admin, ['nama' => 'Sudah Diperiksa']);
        $this->buatAnggota($admin, ['nama' => 'Belum Diperiksa']);
        $this->hasil($admin, $ada, '2026-02-01');

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Sudah Diperiksa')->assertSee('Belum Diperiksa')->assertSee('Belum diperiksa');
    }

    public function test_dashboard_kosong_tidak_error(): void
    {
        $this->actingAs($this->buatAdmin())->get('/admin/dashboard')->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => $r['anggota_aktif'] === 0 && $r['rata_berat'] === null);
    }

    public function test_anggota_tidak_bisa_membuka_dashboard_admin(): void
    {
        $this->actingAs($this->buatAnggota($this->buatAdmin()))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_service_rentang_tanggal(): void
    {
        $admin = $this->buatAdmin();
        $a = $this->buatAnggota($admin);
        $this->hasil($admin, $a, '2026-01-01', ['berat_badan' => 70]);
        $this->hasil($admin, $a, '2026-03-01', ['berat_badan' => 60]);

        $svc = app(AnalitikService::class);
        $k = $admin->komunitasDikelola;

        $this->assertSame(60.0, (float) $svc->terbaruPerAnggota($k)->first()->berat_badan);
        $this->assertSame(70.0, (float) $svc->terbaruPerAnggota($k, null, '2026-02-01')->first()->berat_badan);
        $this->assertCount(1, $svc->rataRataPerTanggal($k, '2026-02-01', null));
    }
}