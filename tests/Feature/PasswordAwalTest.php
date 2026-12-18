<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PasswordAwalTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function anggotaMenunggu(): array
    {
        $anggota = $this->buatAnggota($this->buatAdmin(), password: null);
        $token = $anggota->buatTokenPassword();
        $anggota->save();

        return [$anggota, $token];
    }

    public function test_halaman_dibuka_dari_tautan_valid(): void
    {
        [, $token] = $this->anggotaMenunggu();

        $this->get("/atur-password/$token")->assertOk()->assertSee('Simpan Password');
    }

    public function test_anggota_membuat_password_lalu_akun_aktif_dan_bisa_login(): void
    {
        [$anggota, $token] = $this->anggotaMenunggu();

        $this->post("/atur-password/$token", ['password' => 'Sehat12345', 'password_confirmation' => 'Sehat12345'])
            ->assertRedirect(route('login'));

        $anggota->refresh();
        $this->assertSame('aktif', $anggota->statusAkun());
        $this->assertNull($anggota->token_password);
        $this->assertTrue(Hash::check('Sehat12345', $anggota->password_hash));
        $this->assertStringNotContainsString('Sehat12345', $anggota->password_hash);

        $this->post('/login', ['email' => $anggota->email, 'password' => 'Sehat12345'])
            ->assertRedirect(route('riwayat.index'));
    }

    public function test_konfirmasi_password_tidak_sama_ditolak(): void
    {
        [$anggota, $token] = $this->anggotaMenunggu();

        $this->post("/atur-password/$token", ['password' => 'Sehat12345', 'password_confirmation' => 'Beda12345'])
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak sama.']);
        $this->assertNull($anggota->fresh()->password_hash);
    }

    public function test_password_lemah_ditolak(): void
    {
        [, $token] = $this->anggotaMenunggu();

        $this->post("/atur-password/$token", ['password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors('password');
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        [$anggota, $token] = $this->anggotaMenunggu();
        $anggota->update(['token_kedaluwarsa' => now()->subMinute()]);

        $this->get("/atur-password/$token")->assertOk()->assertSee('kedaluwarsa');
        $this->post("/atur-password/$token", ['password' => 'Sehat12345', 'password_confirmation' => 'Sehat12345'])
            ->assertSessionHasErrors('password');
        $this->assertNull($anggota->fresh()->password_hash);
    }

    public function test_token_asal_atau_acak_ditolak(): void
    {
        $this->anggotaMenunggu();

        $this->get('/atur-password/tokenpalsu')->assertOk()->assertSee('tidak valid');
    }

    public function test_token_sekali_pakai(): void
    {
        [, $token] = $this->anggotaMenunggu();
        $data = ['password' => 'Sehat12345', 'password_confirmation' => 'Sehat12345'];

        $this->post("/atur-password/$token", $data)->assertRedirect(route('login'));
        $this->post("/atur-password/$token", ['password' => 'Lain123456', 'password_confirmation' => 'Lain123456'])
            ->assertSessionHasErrors('password');
    }

    public function test_akun_nonaktif_tidak_bisa_memakai_tautan(): void
    {
        [$anggota, $token] = $this->anggotaMenunggu();
        $anggota->nonaktifkan();

        $this->get("/atur-password/$token")->assertSee('tidak valid');
    }
}
