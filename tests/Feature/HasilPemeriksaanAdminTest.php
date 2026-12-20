<?php

namespace Tests\Feature;

use App\Exports\LembarExport;
use App\Exports\PemeriksaanBanyakExport;
use App\Models\HasilPemeriksaan;
use App\Models\Laporan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class HasilPemeriksaanAdminTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private function hasil(Pengguna $admin, Pengguna $anggota, string $tanggal, int $rating, float $lemak = 25.0): HasilPemeriksaan
    {
        return HasilPemeriksaan::create([
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'tanggal_pemeriksaan' => $tanggal, 'usia' => 30, 'tinggi_badan' => 165.5, 'berat_badan' => 70.0,
            'lemak_tubuh' => $lemak, 'kadar_air' => 50.0, 'massa_otot' => 35.0, 'physique_rating' => $rating,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => 2.5, 'lemak_perut' => 8,
        ]);
    }

    /** Admin A dengan Ani (rating 8 dan 5) dan Budi (rating 3); Candra milik komunitas lain. */
    private function siap(): array
    {
        $admin = $this->buatAdmin('a@test.id');
        $adminLain = $this->buatAdmin('b@test.id');
        $ani = $this->buatAnggota($admin, ['nama' => 'Ani Tinggi']);
        $budi = $this->buatAnggota($admin, ['nama' => 'Budi Rendah']);
        $candra = $this->buatAnggota($adminLain, ['nama' => 'Candra Asing']);

        $this->hasil($admin, $ani, '2026-02-01', 5, 24.0);
        $this->hasil($admin, $ani, '2026-03-01', 8, 18.0);
        $this->hasil($admin, $budi, '2026-02-15', 3, 33.0);
        $this->hasil($adminLain, $candra, '2026-02-15', 9, 10.0);

        return [$admin, $ani, $budi, $candra];
    }

    // ---- halaman Hasil Pemeriksaan Anggota ----

    public function test_admin_melihat_hasil_komunitasnya_saja(): void
    {
        [$admin] = $this->siap();

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan')->assertOk()
            ->assertSee('Ani Tinggi')->assertSee('Budi Rendah')->assertDontSee('Candra Asing')
            ->assertSee('Ekspor Laporan')->assertSee('3 hasil pemeriksaan dari 2 anggota');
    }

    public function test_filter_anggota_dan_tanggal(): void
    {
        [$admin, $ani] = $this->siap();

        // Nama semua anggota juga muncul di daftar centang filter, sehingga yang diperiksa adalah baris tabelnya.
        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?id_anggota[]='.$ani->id_pengguna)
            ->assertSee('2 hasil pemeriksaan dari 1 anggota')
            ->assertViewHas('baris', fn ($b) => $b->pluck('nama_anggota')->unique()->all() === ['Ani Tinggi']);

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?rentang_awal=2026-02-10&rentang_akhir=2026-02-28')
            ->assertViewHas('baris', fn ($b) => $b->pluck('nama_anggota')->all() === ['Budi Rendah']);
    }

    public function test_pengurutan_default_tanggal_terbaru_dan_menurut_kolom(): void
    {
        [$admin] = $this->siap();

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan')
            ->assertViewHas('baris', fn ($b) => $b->pluck('nama_anggota')->all() === ['Ani Tinggi', 'Budi Rendah', 'Ani Tinggi']);   // 1 Mar, 15 Feb, 1 Feb

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?urut=physique_rating&arah=desc')
            ->assertViewHas('baris', fn ($b) => $b->pluck('physique_rating')->map(fn ($r) => (int) $r)->all() === [8, 5, 3]);

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?urut=lemak_tubuh&arah=asc')
            ->assertViewHas('baris', fn ($b) => $b->pluck('nama_anggota')->all() === ['Ani Tinggi', 'Ani Tinggi', 'Budi Rendah']);   // 18, 24, 33

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?urut=nama&arah=desc')
            ->assertViewHas('baris', fn ($b) => $b->first()->nama_anggota === 'Budi Rendah');
    }

    public function test_kolom_urut_tidak_valid_ditolak(): void
    {
        [$admin] = $this->siap();

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?urut=password_hash')->assertSessionHasErrors('urut');
        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?arah=sembarang')->assertSessionHasErrors('arah');
    }

    public function test_anggota_komunitas_lain_tidak_bisa_difilter(): void
    {
        [$admin, , , $candra] = $this->siap();

        $this->actingAs($admin)->get('/admin/hasil-pemeriksaan?id_anggota[]='.$candra->id_pengguna)->assertSessionHasErrors('id_anggota.0');
    }

    public function test_anggota_dan_tamu_tidak_boleh_membuka_halaman_ini(): void
    {
        [, $ani] = $this->siap();

        $this->actingAs($ani)->get('/admin/hasil-pemeriksaan')->assertForbidden();
        Auth::logout();
        $this->get('/admin/hasil-pemeriksaan')->assertRedirect(route('login'));
    }

    // ---- ekspor banyak anggota ----

    public function test_ekspor_gabungan_excel_urut_rating_tertinggi_dan_tanpa_anggota_lain(): void
    {
        [$admin] = $this->siap();
        Excel::fake();

        $this->actingAs($admin)->get('/ekspor/unduh?format=xlsx&susunan=gabungan')->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-gabungan-'.now()->format('Ymd').'.xlsx', function (LembarExport $e) {
            $nama = array_column($e->array(), 0);
            $this->assertSame(['Ani Tinggi', 'Ani Tinggi', 'Budi Rendah'], $nama);   // rating 8, 5, 3
            $this->assertSame('Nama', $e->headings()[0]);
            $this->assertSame('Tanggal', $e->headings()[1]);

            return true;
        });
        $this->assertSame(1, Laporan::where('jenis_laporan', 'pemeriksaan_anggota')->whereNull('id_anggota')->count());
    }

    public function test_ekspor_per_anggota_excel_satu_sheet_per_anggota(): void
    {
        [$admin] = $this->siap();
        Excel::fake();

        $this->actingAs($admin)->get('/ekspor/unduh?format=xlsx&susunan=per_anggota')->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-per-anggota-'.now()->format('Ymd').'.xlsx', function (PemeriksaanBanyakExport $e) {
            $judul = array_map(fn (\Maatwebsite\Excel\Concerns\WithTitle $s) => $s->title(), $e->sheets());
            $this->assertSame(['Ani Tinggi', 'Budi Rendah'], $judul);
            $sheet = $e->sheets()[0];
            $this->assertInstanceOf(LembarExport::class, $sheet);
            $this->assertCount(2, $sheet->array());   // Ani: 2 pemeriksaan

            return true;
        });
    }

    public function test_ekspor_sebagian_anggota_dengan_rentang_tanggal(): void
    {
        [$admin, $ani, $budi] = $this->siap();
        Excel::fake();

        $this->actingAs($admin)->get('/ekspor/unduh?format=xlsx&susunan=gabungan&rentang_awal=2026-02-10&id_anggota[]='.$ani->id_pengguna.'&id_anggota[]='.$budi->id_pengguna)->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-gabungan-'.now()->format('Ymd').'.xlsx', fn (LembarExport $e) => array_column($e->array(), 0) === ['Ani Tinggi', 'Budi Rendah']);
    }

    public function test_ekspor_satu_anggota_per_anggota_tetap_laporan_perorangan(): void
    {
        [$admin, $ani] = $this->siap();
        Excel::fake();

        $this->actingAs($admin)->get('/ekspor/unduh?format=xlsx&id_anggota[]='.$ani->id_pengguna)->assertOk();

        Excel::assertDownloaded('laporan-pemeriksaan-ani-tinggi-'.now()->format('Ymd').'.xlsx');
        $this->assertSame($ani->id_pengguna, Laporan::first()->id_anggota);
    }

    public function test_ekspor_pdf_gabungan_dan_per_anggota_terunduh(): void
    {
        [$admin] = $this->siap();

        foreach (['gabungan', 'per_anggota'] as $susunan) {
            $this->actingAs($admin)->get("/ekspor/unduh?format=pdf&susunan={$susunan}")
                ->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_ekspor_tanpa_data_pada_rentang_memberi_peringatan(): void
    {
        [$admin] = $this->siap();

        $this->actingAs($admin)->get('/ekspor/unduh?format=pdf&susunan=gabungan&rentang_awal=2030-01-01')
            ->assertSessionHas('peringatan');
        $this->assertSame(0, Laporan::count());
    }

    public function test_ekspor_menolak_anggota_komunitas_lain_dan_susunan_tidak_valid(): void
    {
        [$admin, , , $candra] = $this->siap();

        $this->actingAs($admin)->get('/ekspor/unduh?format=pdf&id_anggota[]='.$candra->id_pengguna)->assertSessionHasErrors('id_anggota.0');
        $this->actingAs($admin)->get('/ekspor/unduh?format=pdf&susunan=acak')->assertSessionHasErrors('susunan');
    }

    public function test_halaman_ekspor_terisi_dari_filter_halaman_hasil(): void
    {
        [$admin, $ani] = $this->siap();

        $this->actingAs($admin)->get('/ekspor?jenis=pemeriksaan_anggota&id_anggota[]='.$ani->id_pengguna.'&rentang_awal=2026-02-10')
            ->assertOk()
            ->assertSee('value="'.$ani->id_pengguna.'" checked', false)
            ->assertSee('value="2026-02-10"', false);
    }
}