<?php

namespace Tests\Feature;

use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use App\Models\TargetBentukBadan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class TargetTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function hasil(Pengguna $admin, Pengguna $anggota, string $tanggal, int $rating): void
    {
        HasilPemeriksaan::create([
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'tanggal_pemeriksaan' => $tanggal, 'usia' => 30, 'tinggi_badan' => 165.5, 'berat_badan' => 70.0,
            'lemak_tubuh' => 25.0, 'kadar_air' => 50.0, 'massa_otot' => 35.0, 'physique_rating' => $rating,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => 2.5, 'lemak_perut' => 8,
        ]);
    }

    public function test_rumus_kedekatan(): void
    {
        $this->assertSame(100, TargetBentukBadan::kedekatan(7, 7));
        $this->assertSame(75, TargetBentukBadan::kedekatan(5, 7));
        $this->assertSame(75, TargetBentukBadan::kedekatan(7, 5));   // target di bawah rating juga dihitung
        $this->assertSame(0, TargetBentukBadan::kedekatan(1, 9));
        $this->assertSame(2, TargetBentukBadan::gap(5, 7));
    }

    public function test_anggota_memilih_target(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($anggota)->post('/target', ['physique_target' => 7])
            ->assertRedirect(route('target.index'))->assertSessionHas('status');

        $this->assertSame(7, TargetBentukBadan::aktifDari($anggota->id_pengguna)->physique_target);
    }

    public function test_ganti_target_menonaktifkan_yang_lama_dan_hanya_satu_aktif(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($anggota)->post('/target', ['physique_target' => 6]);
        $this->actingAs($anggota)->post('/target', ['physique_target' => 8]);

        $this->assertSame(2, TargetBentukBadan::where('id_anggota', $anggota->id_pengguna)->count());
        $this->assertSame(1, TargetBentukBadan::where('id_anggota', $anggota->id_pengguna)->where('status_aktif', true)->count());
        $this->assertSame(8, TargetBentukBadan::aktifDari($anggota->id_pengguna)->physique_target);
    }

    public function test_memilih_target_yang_sama_tidak_membuat_baris_baru(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($anggota)->post('/target', ['physique_target' => 6]);
        $this->actingAs($anggota)->post('/target', ['physique_target' => 6])->assertSessionHas('peringatan');

        $this->assertSame(1, TargetBentukBadan::count());
    }

    public function test_target_di_luar_1_sampai_9_ditolak(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        foreach (['0', '10', 'abc', '', '5.5'] as $nilai) {
            $this->actingAs($anggota)->post('/target', ['physique_target' => $nilai])->assertSessionHasErrors('physique_target');
        }
        $this->assertSame(0, TargetBentukBadan::count());
    }

    public function test_progress_bar_memakai_pemeriksaan_terbaru(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $this->hasil($admin, $anggota, '2026-01-01', 2);
        $this->hasil($admin, $anggota, '2026-02-01', 5); // terbaru
        TargetBentukBadan::aktifkan($anggota->id_pengguna, 7);

        $this->actingAs($anggota)->get('/target')->assertOk()
            ->assertViewHas('gap', 2)->assertViewHas('persen', 75)->assertSee('75%');
    }

    public function test_tanpa_data_pemeriksaan_atau_target_tampil_pesan(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($anggota)->get('/target')->assertOk()
            ->assertViewHas('persen', null)->assertSee('Belum ada data pemeriksaan');

        $this->hasil($admin, $anggota, '2026-02-01', 5);
        $this->actingAs($anggota)->get('/target')->assertSee('Pilih target terlebih dahulu');
    }

    public function test_data_target_dan_pemeriksaan_milik_orang_lain_tidak_terpakai(): void
    {
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        $lain = $this->buatAnggota($admin);
        $this->hasil($admin, $lain, '2026-02-01', 9);
        TargetBentukBadan::aktifkan($lain->id_pengguna, 9);

        $this->actingAs($saya)->get('/target')->assertViewHas('terbaru', null)->assertViewHas('target', null);
    }

    public function test_admin_dan_tamu_tidak_bisa_mengakses(): void
    {
        $this->get('/target')->assertRedirect(route('login'));
        $this->actingAs($this->buatAdmin())->get('/target')->assertForbidden();
        $this->actingAs($this->buatAdmin('x@test.id'))->post('/target', ['physique_target' => 5])->assertForbidden();
    }
}