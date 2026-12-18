<?php

namespace Tests\Feature;

use App\Models\JadwalPemeriksaan;
use App\Models\Pengguna;
use App\Models\PengingatJadwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Hari uji: Rabu 16 Des 2026. Jadwal default komunitas uji: Sabtu 06:00 → 19 Des, 26 Des, 2 Jan, … */
class JadwalPengingatTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00:00');
    }

    private function jadwalPada(Pengguna $admin, string $tanggal): ?JadwalPemeriksaan
    {
        return JadwalPemeriksaan::where('id_komunitas', $admin->komunitasDikelola->id_komunitas)->whereDate('tanggal', $tanggal)->first();
    }

    // ---- Jadwal (FR-15, FR-16, FR-19) ----

    public function test_jadwal_default_delapan_sesi_hari_sabtu_dan_idempoten(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/admin/jadwal')->assertOk()->assertSee('Sabtu, 19 Desember 2026');
        $this->actingAs($admin)->get('/admin/jadwal')->assertOk();

        $semua = JadwalPemeriksaan::orderBy('tanggal')->get();
        $this->assertCount(8, $semua);
        $this->assertSame('2026-12-19', $semua->first()->tanggal->toDateString());
        $this->assertTrue($semua->every(fn ($j) => $j->tanggal->dayOfWeekIso === 6 && $j->jenis_jadwal === 'default'));
        $this->assertSame('06:00', $semua->first()->waktuTampil());
    }

    public function test_override_tidak_membuat_jadwal_default_baru_pada_tanggal_asal(): void
    {
        $admin = $this->buatAdmin();
        $this->actingAs($admin)->get('/admin/jadwal');
        $j = $this->jadwalPada($admin, '2026-12-19');

        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-20', 'waktu' => '07:30'])
            ->assertRedirect(route('admin.jadwal.index'))->assertSessionHas('status');

        $this->actingAs($admin)->get('/admin/jadwal')->assertOk();

        $j->refresh();
        $this->assertSame('override', $j->jenis_jadwal);
        $this->assertSame('2026-12-20', $j->tanggal->toDateString());
        $this->assertSame('07:30', $j->waktuTampil());
        $this->assertNull($this->jadwalPada($admin, '2026-12-19')); // tidak muncul lagi
        $this->assertSame(8, JadwalPemeriksaan::count());
    }

    public function test_mengembalikan_ke_nilai_default_mengubah_jenis_jadi_default(): void
    {
        $admin = $this->buatAdmin();
        $this->actingAs($admin)->get('/admin/jadwal');
        $j = $this->jadwalPada($admin, '2026-12-19');

        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-20', 'waktu' => '07:00']);
        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-19', 'waktu' => '06:00']);

        $this->assertSame('default', $j->fresh()->jenis_jadwal);
    }

    public function test_validasi_ubah_jadwal(): void
    {
        $admin = $this->buatAdmin();
        $this->actingAs($admin)->get('/admin/jadwal');
        $j = $this->jadwalPada($admin, '2026-12-19');

        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-15', 'waktu' => '06:00'])
            ->assertSessionHasErrors('tanggal');                                    // masa lalu
        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-26', 'waktu' => '06:00'])
            ->assertSessionHasErrors('tanggal');                                    // bentrok dengan sesi lain
        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-20', 'waktu' => '25:99'])
            ->assertSessionHasErrors('waktu');
        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => 'bukan', 'waktu' => '06:00'])
            ->assertSessionHasErrors('tanggal');

        $this->assertSame('2026-12-19', $j->fresh()->tanggal->toDateString());
    }

    public function test_admin_tidak_bisa_mengubah_jadwal_komunitas_lain(): void
    {
        $a = $this->buatAdmin('a@test.id');
        $b = $this->buatAdmin('b@test.id');
        $this->actingAs($b)->get('/admin/jadwal');
        $jb = $this->jadwalPada($b, '2026-12-19');

        $this->actingAs($a)->put("/admin/jadwal/{$jb->id_jadwal}", ['tanggal' => '2026-12-20', 'waktu' => '07:00'])->assertNotFound();
        $this->assertSame('2026-12-19', $jb->fresh()->tanggal->toDateString());
    }

    // ---- Pengingat (FR-17, FR-18, FR-28, FR-29) ----

    public function test_daftar_h_minus_1_berisi_pesan_terisi_dan_tautan_wa(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin, ['nama' => 'Siti Aminah']);
        $this->travelTo('2026-12-18 09:00:00'); // Jumat; sesi Sabtu = besok

        $res = $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')->assertOk();

        $res->assertSee('Siti Aminah')
            ->assertSee('Halo Siti Aminah, besok (Sabtu, 19 Desember 2026) pukul 06:00 ada pemeriksaan komposisi tubuh di Lapangan.')
            ->assertSee('https://wa.me/6281234567890?text=')
            ->assertSee('Belum dikirim');

        $this->assertDatabaseCount('pengingat_jadwal', 1);
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')->assertOk();
        $this->assertDatabaseCount('pengingat_jadwal', 1); // tidak dobel
    }

    public function test_tanpa_jadwal_pada_tanggal_target_menampilkan_pesan(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);

        // Rabu 16 Des: H-1 = Kamis 17 Des (tidak ada sesi)
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')
            ->assertOk()->assertSee('Belum ada pengingat yang perlu dikirim');
        $this->assertDatabaseCount('pengingat_jadwal', 0);
    }

    public function test_jenis_otomatis_hari_h_bila_hari_ini_ada_sesi(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);
        $this->travelTo('2026-12-19 05:00:00'); // Sabtu

        $this->actingAs($admin)->get('/admin/pengingat')->assertOk()->assertViewHas('jenis', 'HARI-H');
    }

    public function test_hanya_anggota_aktif_masuk_daftar(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin, ['nama' => 'Aktif Satu']);
        $this->buatAnggota($admin, ['nama' => 'Nonaktif Dua', 'status_aktif' => false]);
        $this->travelTo('2026-12-18 09:00:00');

        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')->assertSee('Aktif Satu')->assertDontSee('Nonaktif Dua');
    }

    public function test_nomor_tidak_valid_tidak_punya_tombol_kirim(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $anggota->anggota->update(['nomor_whatsapp' => '']);
        $this->travelTo('2026-12-18 09:00:00');

        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')
            ->assertSee('Nomor WhatsApp belum valid')->assertDontSee('wa.me/');
    }

    public function test_alur_status_pengiriman(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1');
        $p = PengingatJadwal::first();

        // belum → dilewati → sudah
        $this->actingAs($admin)->post("/admin/pengingat/{$p->id_pengingat}/lewati")->assertSessionHas('status');
        $this->assertSame('dilewati', $p->fresh()->status_kirim);

        $this->actingAs($admin)->post("/admin/pengingat/{$p->id_pengingat}/terkirim")->assertSessionHas('status');
        $p->refresh();
        $this->assertSame('sudah_dikirim', $p->status_kirim);
        $this->assertSame($admin->id_pengguna, $p->id_admin);
        $this->assertNotNull($p->waktu_status);

        // sudah dikirim tidak bisa dilewati / ditandai lagi
        $this->actingAs($admin)->post("/admin/pengingat/{$p->id_pengingat}/lewati")->assertSessionHas('peringatan');
        $this->actingAs($admin)->post("/admin/pengingat/{$p->id_pengingat}/terkirim")->assertSessionHas('peringatan');
        $this->assertSame('sudah_dikirim', $p->fresh()->status_kirim);
    }

    public function test_jadwal_diubah_mereset_status_dan_menyusun_ulang_pesan(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin, ['nama' => 'Siti']);
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1');
        $p = PengingatJadwal::first();
        $this->actingAs($admin)->post("/admin/pengingat/{$p->id_pengingat}/terkirim");

        $j = $this->jadwalPada($admin, '2026-12-19');
        $this->actingAs($admin)->put("/admin/jadwal/{$j->id_jadwal}", ['tanggal' => '2026-12-20', 'waktu' => '07:30'])
            ->assertSessionHas('status');

        $p->refresh();
        $this->assertSame('belum_dikirim', $p->status_kirim);
        $this->assertStringContainsString('Minggu, 20 Desember 2026', $p->isi_pesan);
        $this->assertStringContainsString('07:30', $p->isi_pesan);
    }

    public function test_pengingat_kedaluwarsa_setelah_tanggal_jadwal_terlewat(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);
        $this->buatAnggota($admin);
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1');
        [$a, $b] = PengingatJadwal::orderBy('id_pengingat')->get()->all();
        $this->actingAs($admin)->post("/admin/pengingat/{$b->id_pengingat}/terkirim");

        $this->travelTo('2026-12-20 08:00:00'); // sesi 19 Des sudah lewat
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1')->assertOk();

        $this->assertSame('kedaluwarsa', $a->fresh()->status_kirim);
        $this->assertSame('sudah_dikirim', $b->fresh()->status_kirim); // tetap
        $this->actingAs($admin)->post("/admin/pengingat/{$a->id_pengingat}/terkirim")->assertSessionHas('peringatan');
    }

    public function test_simpan_template_memperbarui_pesan_belum_dikirim_saja(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin);
        $this->buatAnggota($admin);
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingAs($admin)->get('/admin/pengingat?jenis=H-1');
        [$belum, $sudah] = PengingatJadwal::orderBy('id_pengingat')->get()->all();
        $this->actingAs($admin)->post("/admin/pengingat/{$sudah->id_pengingat}/terkirim");
        $teksLama = $sudah->fresh()->isi_pesan;

        $this->actingAs($admin)->put('/admin/pengingat/template', [
            'jenis' => 'H-1',
            'isi_template' => 'Hai {nama}! Besok {tanggal} jam {waktu} di {lokasi}.',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertStringStartsWith('Hai Anggota', $belum->fresh()->isi_pesan);
        $this->assertSame($teksLama, $sudah->fresh()->isi_pesan);
    }

    public function test_template_tidak_valid_ditolak(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->put('/admin/pengingat/template', ['jenis' => 'H-1', 'isi_template' => 'Halo {nama}'])
            ->assertSessionHasErrors('isi_template');
        $this->actingAs($admin)->put('/admin/pengingat/template', ['jenis' => 'H-1', 'isi_template' => 'Halo {nama} {tanggal} {waktu} {lokasi} {x}'])
            ->assertSessionHasErrors('isi_template');
        $this->actingAs($admin)->put('/admin/pengingat/template', ['jenis' => 'LAIN', 'isi_template' => 'x'])
            ->assertSessionHasErrors('jenis');
    }

    public function test_admin_tidak_bisa_mengubah_status_pengingat_komunitas_lain(): void
    {
        $a = $this->buatAdmin('a@test.id');
        $b = $this->buatAdmin('b@test.id');
        $this->buatAnggota($b);
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingAs($b)->get('/admin/pengingat?jenis=H-1');
        $pb = PengingatJadwal::first();

        $this->actingAs($a)->post("/admin/pengingat/{$pb->id_pengingat}/terkirim")->assertNotFound();
        $this->assertSame('belum_dikirim', $pb->fresh()->status_kirim);
    }

    public function test_anggota_tidak_bisa_mengakses_halaman_jadwal_dan_pengingat(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($anggota)->get('/admin/jadwal')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/pengingat')->assertForbidden();
        $this->actingAs($anggota)->put('/admin/pengingat/template', [])->assertForbidden();
    }
}