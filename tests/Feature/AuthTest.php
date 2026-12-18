<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    public function test_admin_login_diarahkan_ke_dashboard_admin(): void
    {
        $admin = $this->buatAdmin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_anggota_login_diarahkan_ke_riwayat(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->post('/login', ['email' => $anggota->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('riwayat.index'));
    }

    public function test_password_salah_dan_email_salah_menampilkan_pesan_yang_sama(): void
    {
        $admin = $this->buatAdmin();

        $a = $this->from('/login')->post('/login', ['email' => $admin->email, 'password' => 'salah']);
        $b = $this->from('/login')->post('/login', ['email' => 'tidakada@test.id', 'password' => 'salah']);

        $a->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $b->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak_dengan_pesan_hubungi_admin(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin(), ['status_aktif' => false]);

        $this->post('/login', ['email' => $anggota->email, 'password' => 'Rahasia123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda nonaktif. Silakan hubungi admin.']);
        $this->assertGuest();
    }

    public function test_akun_menunggu_password_tidak_bisa_login(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin(), password: null);

        $this->post('/login', ['email' => $anggota->email, 'password' => ''])->assertSessionHasErrors();
        $this->post('/login', ['email' => $anggota->email, 'password' => 'apapun123'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/riwayat')->assertRedirect(route('login'));
    }

    // FR-05 / NFR-05: pembatasan akses berdasarkan peran
    public function test_anggota_tidak_bisa_membuka_halaman_admin(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());

        $this->actingAs($anggota)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/anggota')->assertForbidden();
        $this->actingAs($anggota)->post('/admin/anggota', $this->dataAnggotaBaru())->assertForbidden();
    }

    public function test_admin_tidak_bisa_membuka_halaman_anggota(): void
    {
        $this->actingAs($this->buatAdmin())->get('/riwayat')->assertForbidden();
    }

    public function test_akun_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan(): void
    {
        $anggota = $this->buatAnggota($this->buatAdmin());
        $this->actingAs($anggota);
        $anggota->update(['status_aktif' => false]);

        $this->get('/riwayat')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
