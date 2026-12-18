<?php

namespace Tests\Feature;

use App\Models\TemplatePesan;
use App\Support\Tanggal;
use Carbon\Carbon;
use Tests\TestCase;

class TemplatePesanTest extends TestCase
{
    public function test_isi_valid_wajib_memuat_empat_penanda(): void
    {
        $this->assertTrue(TemplatePesan::isiValid('Halo {nama}, {tanggal} {waktu} di {lokasi}'));
        $this->assertStringContainsString('{waktu}', TemplatePesan::galatIsi('Halo {nama}, {tanggal} di {lokasi}'));
        $this->assertNotNull(TemplatePesan::galatIsi('   '));
    }

    public function test_penanda_tidak_dikenal_ditolak(): void
    {
        $this->assertStringContainsString('{foo}', TemplatePesan::galatIsi('Halo {nama} {tanggal} {waktu} {lokasi} {foo}'));
    }

    public function test_render_mengganti_semua_penanda_tanpa_rekursi(): void
    {
        $t = new TemplatePesan(['isi_template' => 'Halo {nama}, {tanggal} {waktu} di {lokasi}']);

        $this->assertSame(
            'Halo Budi {lokasi}, Sabtu 06:00 di GOR',
            $t->render(['nama' => 'Budi {lokasi}', 'tanggal' => 'Sabtu', 'waktu' => '06:00', 'lokasi' => 'GOR']),
        );
    }

    public function test_format_tanggal_dan_nama_hari_indonesia(): void
    {
        $this->assertSame('Sabtu, 19 Desember 2026', Tanggal::panjang(Carbon::parse('2026-12-19')));
        $this->assertSame(6, Tanggal::nomorHari(' Sabtu '));
        $this->assertSame(7, Tanggal::nomorHari('MINGGU'));
        $this->assertNull(Tanggal::nomorHari('xyz'));
    }
}