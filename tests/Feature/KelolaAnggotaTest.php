<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class KelolaAnggotaTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['herbalife.brevo.api_key' => 'kunci-uji']);
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'x'], 201)]);
    }

    public function test_admin_menambah_anggota_dan_email_dikirim_lewat_brevo(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/admin/anggota', $this->dataAnggotaBaru())
            ->assertRedirect(route('admin.anggota.index'))
            ->assertSessionHas('status');

        $pengguna = Pengguna::where('email', 'budi@test.id')->firstOrFail();
        $this->assertSame('anggota', $pengguna->peran);
        $this->assertTrue($pengguna->status_aktif);
        $this->assertNull($pengguna->password_hash);
        $this->assertSame('menunggu_password', $pengguna->statusAkun());
        $this->assertSame('6281234567890', $pengguna->anggota->nomor_whatsapp); // dinormalkan
        $this->assertSame($admin->komunitasDikelola->id_komunitas, $pengguna->anggota->id_komunitas);

        Http::assertSent(fn ($req) => $req->url() === 'https://api.brevo.com/v3/smtp/email'
            && $req->hasHeader('api-key', 'kunci-uji')
            && $req['to'][0]['email'] === 'budi@test.id'
            && str_contains($req['htmlContent'], '/atur-password/'));
    }

    public function test_token_disimpan_dalam_bentuk_hash(): void
    {
        $this->actingAs($this->buatAdmin())->post('/admin/anggota', $this->dataAnggotaBaru());

        $pengguna = Pengguna::where('email', 'budi@test.id')->first();
        Http::assertSent(function ($req) use ($pengguna) {
            preg_match('#/atur-password/([A-Za-z0-9]+)#', $req['htmlContent'], $m);

            return isset($m[1]) && $pengguna->token_password === hash('sha256', $m[1])
                && $pengguna->token_password !== $m[1];
        });
    }

    public function test_email_gagal_terkirim_tetap_menyimpan_akun_dan_menampilkan_peringatan(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'error'], 500)]);

        $this->actingAs($this->buatAdmin())->post('/admin/anggota', $this->dataAnggotaBaru())
            ->assertSessionHas('peringatan');

        $this->assertDatabaseHas('pengguna', ['email' => 'budi@test.id']);
    }

    public function test_email_duplikat_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $this->buatAnggota($admin, ['email' => 'budi@test.id']);

        $this->actingAs($admin)->post('/admin/anggota', $this->dataAnggotaBaru())
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);
    }

    public function test_nomor_whatsapp_tidak_valid_ditolak(): void
    {
        foreach (['abc', '12345', '0812', '+1 202 555 0100'] as $nomor) {
            $this->actingAs($this->buatAdmin("a{$nomor}@t.id"))
                ->post('/admin/anggota', $this->dataAnggotaBaru(['nomor_whatsapp' => $nomor]))
                ->assertSessionHasErrors('nomor_whatsapp');
        }
    }

    public function test_format_nomor_whatsapp_umum_dinormalkan(): void
    {
        $admin = $this->buatAdmin();

        foreach (['081234567890', '+62 812-3456-7890', '6281234567890', '81234567890'] as $i => $nomor) {
            $this->actingAs($admin)->post('/admin/anggota', $this->dataAnggotaBaru([
                'email' => "n$i@test.id", 'nomor_whatsapp' => $nomor,
            ]))->assertSessionHasNoErrors();
        }

        $this->assertSame(4, Anggota::where('nomor_whatsapp', '6281234567890')->count());
    }

    public function test_data_wajib_dilengkapi(): void
    {
        $this->actingAs($this->buatAdmin())->post('/admin/anggota', [])
            ->assertSessionHasErrors(['nama', 'email', 'nomor_whatsapp', 'tanggal_lahir', 'jenis_kelamin']);
    }

    public function test_tanggal_lahir_di_masa_depan_ditolak(): void
    {
        $this->actingAs($this->buatAdmin())
            ->post('/admin/anggota', $this->dataAnggotaBaru(['tanggal_lahir' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_admin_mengubah_profil_anggota(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->put("/admin/anggota/{$anggota->id_pengguna}", $this->dataAnggotaBaru([
            'nama' => 'Nama Baru', 'email' => $anggota->email, 'nomor_whatsapp' => '082111222333',
        ]))->assertRedirect(route('admin.anggota.index'));

        $anggota->refresh();
        $this->assertSame('Nama Baru', $anggota->nama);
        $this->assertSame('6282111222333', $anggota->anggota->nomor_whatsapp);
    }

    public function test_ubah_profil_dengan_email_milik_anggota_lain_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $a = $this->buatAnggota($admin);
        $b = $this->buatAnggota($admin);

        $this->actingAs($admin)->put("/admin/anggota/{$a->id_pengguna}", $this->dataAnggotaBaru(['email' => $b->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_menonaktifkan_akun_dan_data_tetap_ada(): void
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post("/admin/anggota/{$anggota->id_pengguna}/nonaktifkan")
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertFalse($anggota->fresh()->status_aktif);
        $this->assertDatabaseHas('anggota', ['id_pengguna' => $anggota->id_pengguna]);

        Auth::logout();
        $this->post('/login', ['email' => $anggota->email, 'password' => 'Rahasia123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda nonaktif. Silakan hubungi admin.']);
    }

    public function test_kirim_ulang_tautan_hanya_untuk_akun_menunggu_password(): void
    {
        $admin = $this->buatAdmin();
        $menunggu = $this->buatAnggota($admin, password: null);
        $aktif = $this->buatAnggota($admin);

        $this->actingAs($admin)->post("/admin/anggota/{$menunggu->id_pengguna}/kirim-ulang")
            ->assertSessionHas('status');
        Http::assertSentCount(1);

        $this->actingAs($admin)->post("/admin/anggota/{$aktif->id_pengguna}/kirim-ulang")
            ->assertSessionHas('peringatan');
        Http::assertSentCount(1);
    }

    // FR-05: admin hanya mengelola komunitasnya sendiri
    public function test_admin_tidak_bisa_mengubah_anggota_komunitas_lain(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $anggotaB = $this->buatAnggota($adminB);

        $this->actingAs($adminA)->put("/admin/anggota/{$anggotaB->id_pengguna}", $this->dataAnggotaBaru(['email' => $anggotaB->email]))
            ->assertNotFound();
        $this->actingAs($adminA)->post("/admin/anggota/{$anggotaB->id_pengguna}/nonaktifkan")->assertNotFound();
        $this->assertTrue($anggotaB->fresh()->status_aktif);
    }

    public function test_daftar_anggota_hanya_menampilkan_komunitas_sendiri(): void
    {
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $milikA = $this->buatAnggota($adminA, ['nama' => 'Milik A']);
        $this->buatAnggota($adminB, ['nama' => 'Milik B']);

        $this->actingAs($adminA)->get('/admin/anggota')
            ->assertOk()->assertSee($milikA->nama)->assertDontSee('Milik B');
    }
}
