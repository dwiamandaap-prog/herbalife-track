<?php

namespace Tests\Feature;

use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PeriodeKeanggotaanTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['herbalife.brevo.api_key' => 'kunci-uji']);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);
    }

    public function test_anggota_baru_langsung_memiliki_periode_berjalan(): void
    {
        $this->travelTo('2026-03-10 09:00:00');
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/anggota', $this->dataAnggotaBaru());

        $anggota = Anggota::firstOrFail();
        $this->assertCount(1, $anggota->periode);
        $this->assertSame('2026-03-10', $anggota->periode[0]->tanggal_aktif->toDateString());
        $this->assertNull($anggota->periode[0]->tanggal_nonaktif);
    }

    public function test_nonaktifkan_mengisi_tanggal_nonaktif(): void
    {
        $this->travelTo('2026-03-10 09:00:00');
        $admin = $this->buatAdmin();
        $pengguna = $this->buatAnggota($admin);
        $pengguna->anggota->mulaiPeriode();

        $this->travelTo('2026-05-20 09:00:00');
        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/nonaktifkan");

        $periode = $pengguna->anggota->periode()->first();
        $this->assertSame('2026-05-20', $periode->tanggal_nonaktif->toDateString());
        $this->assertFalse($pengguna->fresh()->status_aktif);
    }

    public function test_bergabung_kembali_membuat_periode_baru_dan_periode_lama_tetap(): void
    {
        $admin = $this->buatAdmin();
        $pengguna = $this->buatAnggota($admin);

        $this->travelTo('2026-03-10');
        $pengguna->anggota->mulaiPeriode();
        $this->travelTo('2026-05-20');
        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/nonaktifkan");
        $this->travelTo('2026-10-02');
        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/aktifkan")
            ->assertRedirect(route('admin.anggota.index'))->assertSessionHas('status');

        $this->assertTrue($pengguna->fresh()->status_aktif);

        $periode = $pengguna->anggota->periode()->get();
        $this->assertCount(2, $periode);
        $this->assertSame('2026-10-02', $periode[0]->tanggal_aktif->toDateString());   // terbaru di atas
        $this->assertNull($periode[0]->tanggal_nonaktif);
        $this->assertSame('2026-03-10', $periode[1]->tanggal_aktif->toDateString());
        $this->assertSame('2026-05-20', $periode[1]->tanggal_nonaktif->toDateString());
    }

    public function test_mengaktifkan_akun_yang_sudah_aktif_tidak_menambah_periode(): void
    {
        $admin = $this->buatAdmin();
        $pengguna = $this->buatAnggota($admin);
        $pengguna->anggota->mulaiPeriode();

        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/aktifkan")->assertSessionHas('peringatan');

        $this->assertSame(1, $pengguna->anggota->periode()->count());
    }

    public function test_admin_lain_tidak_dapat_mengaktifkan_anggota_komunitas_lain(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $pengguna = $this->buatAnggota($adminA, ['status_aktif' => false]);

        $this->actingAs($adminB)->post("/admin/anggota/{$pengguna->id_pengguna}/aktifkan")->assertNotFound();
        $this->assertFalse($pengguna->fresh()->status_aktif);
    }

    public function test_daftar_menampilkan_tanggal_aktif_nonaktif_dan_periode_sebelumnya(): void
    {
        $admin = $this->buatAdmin();
        $pengguna = $this->buatAnggota($admin, ['nama' => 'Budi Kembali']);

        $this->travelTo('2026-03-10');
        $pengguna->anggota->mulaiPeriode();
        $this->travelTo('2026-05-20');
        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/nonaktifkan");

        $this->actingAs($admin)->get('/admin/anggota')
            ->assertSee('Aktif: 10 Mar 2026')->assertSee('Nonaktif: 20 May 2026')
            ->assertSee('Aktifkan kembali');

        $this->travelTo('2026-10-02');
        $this->actingAs($admin)->post("/admin/anggota/{$pengguna->id_pengguna}/aktifkan");

        $this->actingAs($admin)->get('/admin/anggota')
            ->assertSee('Aktif sejak 02 Oct 2026')->assertSee('1 periode sebelumnya')
            ->assertSee('10 Mar 2026 – 20 May 2026');
    }

    public function test_halaman_login_dan_atur_password_memiliki_tombol_tampilkan_password(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-toggle-password="password"', false);

        $admin = $this->buatAdmin();
        $baru = $this->buatAnggota($admin, [], null);
        $token = $baru->buatTokenPassword();
        $baru->save();

        $this->get("/atur-password/{$token}")->assertOk()
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('data-toggle-password="password_confirmation"', false);
    }
}