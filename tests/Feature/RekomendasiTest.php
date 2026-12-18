<?php

namespace Tests\Feature;

use App\Models\AturanRekomendasi;
use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use App\Models\Rekomendasi;
use App\Models\TargetBentukBadan;
use Database\Seeders\AturanRekomendasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RekomendasiTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private const FOKUS = 'Fokus mengurangi lemak tubuh: perbanyak kardio dan aktivitas harian.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['ml.url' => 'https://ml.test', 'ml.api_key' => 'kunci', 'ml.percobaan' => 1]);
        $this->seed(AturanRekomendasiSeeder::class);
    }

    private function fakeMlSehat(): void
    {
        Http::fake([
            'ml.test/v1/rekomendasi' => Http::response([
                'gap_score' => 2, 'arah' => 'naik', 'kategori_gap' => 'kecil', 'fokus' => 'kurangi_lemak',
                'fokus_teks' => self::FOKUS, 'kepercayaan' => 0.93, 'sumber' => 'ml',
            ]),
            'ml.test/v1/prediksi/physique' => Http::response([
                'physique_rating' => 6, 'kepercayaan' => 0.88, 'kandidat' => [],
            ]),
            'ml.test/v1/prediksi/tren' => Http::response([
                'parameter' => 'berat_badan', 'arah' => 'turun', 'perubahan_per_minggu' => -0.5, 'jumlah_titik' => 3,
                'interval_hari' => 7, 'prediksi' => [['tanggal' => '2026-03-01', 'nilai' => 68.0, 'batas_bawah' => 66.0, 'batas_atas' => 70.0]],
            ]),
        ]);
    }

    private function hasil(Pengguna $admin, Pengguna $anggota, string $tanggal, int $rating = 5): HasilPemeriksaan
    {
        return HasilPemeriksaan::create([
            'id_anggota' => $anggota->id_pengguna, 'id_admin' => $admin->id_pengguna,
            'tanggal_pemeriksaan' => $tanggal, 'usia' => 30, 'tinggi_badan' => 165.5, 'berat_badan' => 70.0,
            'lemak_tubuh' => 25.0, 'kadar_air' => 50.0, 'massa_otot' => 35.0, 'physique_rating' => $rating,
            'kalori_istirahat' => 1500, 'usia_metabolisme' => 28, 'massa_tulang' => 2.5, 'lemak_perut' => 8,
        ]);
    }

    /** Anggota siap: 1 pemeriksaan (rating 5) dan target 7 → gap 2. */
    private function siap(int $target = 7, int $rating = 5): array
    {
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        $this->hasil($admin, $anggota, '2026-02-01', $rating);
        TargetBentukBadan::aktifkan($anggota->id_pengguna, $target);

        return [$admin, $anggota];
    }

    // ---- ML tersedia ----

    public function test_rekomendasi_dengan_analisis_ml(): void
    {
        $this->fakeMlSehat();
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi')
            ->assertRedirect(route('target.index'))
            ->assertSessionHas('status')
            ->assertSessionHas('analisis.perkiraan_rating.rating', 6);

        $r = Rekomendasi::first();
        $this->assertSame(2, $r->gap_score);
        $this->assertSame('kecil', $r->aturan->kategori_gap);
        $this->assertStringContainsString(self::FOKUS, $r->alasan);

        Http::assertSent(fn ($req) => $req->url() === 'https://ml.test/v1/rekomendasi'
            && $req->hasHeader('X-API-Key', 'kunci')
            && $req['physique_rating'] === 5 && $req['physique_target'] === 7
            && $req['jenis_kelamin'] === 'P' && $req['usia'] === 30 && $req['lemak_perut'] === 8);
    }

    public function test_proyeksi_tren_hanya_bila_pemeriksaan_cukup(): void
    {
        $this->fakeMlSehat();
        [$admin, $anggota] = $this->siap();          // baru 1 pemeriksaan

        $this->actingAs($anggota)->post('/target/rekomendasi');
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/prediksi/tren'));

        $this->hasil($admin, $anggota, '2026-02-08');
        $this->hasil($admin, $anggota, '2026-02-15');
        $this->actingAs($anggota)->post('/target/rekomendasi')
            ->assertSessionHas('analisis.proyeksi.berat_badan.arah', 'turun');
        Http::assertSent(fn ($req) => str_contains($req->url(), '/prediksi/tren') && $req['parameter'] === 'lemak_tubuh' && count($req['riwayat']) === 3);
    }

    public function test_klik_ulang_menyegarkan_dan_tidak_menggandakan(): void
    {
        $this->fakeMlSehat();
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi');
        $this->actingAs($anggota)->post('/target/rekomendasi');

        $this->assertSame(1, Rekomendasi::count());
    }

    // ---- ML tidak tersedia → fallback ----

    public function test_ml_tidak_terjangkau_tetap_menghasilkan_rekomendasi_aturan(): void
    {
        Http::fake(['ml.test/*' => fn () => throw new ConnectionException('timeout')]);
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi')
            ->assertRedirect(route('target.index'))->assertSessionHas('peringatan')
            ->assertSessionMissing('analisis');

        $r = Rekomendasi::first();
        $this->assertSame('kecil', $r->aturan->kategori_gap);
        $this->assertStringContainsString('layanan analisis sedang tidak tersedia', $r->alasan);
        Http::assertSentCount(1);                    // panggilan lain dilewati setelah yang pertama gagal
    }

    public function test_ml_mengembalikan_error_server_memakai_fallback(): void
    {
        Http::fake(['ml.test/*' => Http::response(['detail' => 'error'], 500)]);
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi')->assertSessionHas('peringatan');
        $this->assertSame(1, Rekomendasi::count());
        Http::assertSentCount(1);
    }

    public function test_ml_menolak_api_key_memakai_fallback(): void
    {
        Http::fake(['ml.test/*' => Http::response(['detail' => 'API key tidak valid.'], 401)]);
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi');
        $this->assertStringContainsString('aturan', Rekomendasi::first()->alasan);
    }

    public function test_ml_belum_dikonfigurasi_tidak_memanggil_apa_pun(): void
    {
        Http::fake();
        config(['ml.url' => null]);
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi')->assertSessionHas('peringatan');
        $this->assertSame(1, Rekomendasi::count());
        Http::assertNothingSent();
    }

    // ---- prasyarat dan aturan ----

    public function test_tanpa_pemeriksaan_tanpa_target_dan_tanpa_aturan(): void
    {
        Http::fake();
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($anggota)->post('/target/rekomendasi')->assertSessionHas('peringatan', fn ($m) => str_contains($m, 'data pemeriksaan'));

        $this->hasil($admin, $anggota, '2026-02-01');
        $this->actingAs($anggota)->post('/target/rekomendasi')->assertSessionHas('peringatan', fn ($m) => str_contains($m, 'target'));

        TargetBentukBadan::aktifkan($anggota->id_pengguna, 7);
        AturanRekomendasi::query()->delete();
        $this->actingAs($anggota)->post('/target/rekomendasi')->assertSessionHas('peringatan', fn ($m) => str_contains($m, 'aturan'));

        $this->assertSame(0, Rekomendasi::count());
        Http::assertNothingSent();
    }

    public function test_gap_nol_memakai_aturan_tercapai(): void
    {
        Http::fake();
        [, $anggota] = $this->siap(target: 5, rating: 5);

        $this->actingAs($anggota)->post('/target/rekomendasi');

        $r = Rekomendasi::first();
        $this->assertSame(0, $r->gap_score);
        $this->assertSame('tercapai', $r->aturan->kategori_gap);
    }

    public function test_aturan_seeder_menutup_gap_0_sampai_8_tanpa_celah(): void
    {
        foreach (range(0, 8) as $gap) {
            $this->assertNotNull(AturanRekomendasi::cariUntukGap($gap), "Gap {$gap} tidak punya aturan");
        }
        $this->assertSame(4, AturanRekomendasi::count());
        $this->assertSame(
            [[0, 0], [1, 2], [3, 4], [5, 8]],
            AturanRekomendasi::orderBy('gap_min')->get()->map(fn ($a) => [$a->gap_min, $a->gap_max])->all(),
        );
    }

    public function test_alasan_tidak_melebihi_255_karakter(): void
    {
        Http::fake(['ml.test/v1/rekomendasi' => Http::response([
            'fokus_teks' => str_repeat('panjang sekali ', 40), 'sumber' => 'ml', 'kepercayaan' => 0.9,
        ]), 'ml.test/*' => Http::response([], 500)]);
        [, $anggota] = $this->siap();

        $this->actingAs($anggota)->post('/target/rekomendasi');

        $this->assertLessThanOrEqual(255, mb_strlen(Rekomendasi::first()->alasan));
    }

    // ---- P-10 dan P-12 ----

    public function test_halaman_target_menampilkan_rekomendasi_dan_riwayat_dengan_perubahan_skor(): void
    {
        Http::fake(['ml.test/*' => Http::response([], 500)]);
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);
        TargetBentukBadan::aktifkan($anggota->id_pengguna, 7);

        $this->travelTo('2026-02-01 10:00:00');
        $this->hasil($admin, $anggota, '2026-02-01', 3);                      // gap 4
        $this->actingAs($anggota)->post('/target/rekomendasi');

        $this->travelTo('2026-03-01 10:00:00');
        $this->hasil($admin, $anggota, '2026-03-01', 5);                      // gap 2 → membaik 2
        $this->actingAs($anggota)->post('/target/rekomendasi');

        $this->actingAs($anggota)->get('/target')->assertOk()
            ->assertSee('Kardio intensitas sedang dan latihan beban dasar')
            ->assertViewHas('riwayat', fn ($r) => count($r) === 2 && $r[0]['perubahan'] === 2 && $r[1]['perubahan'] === null)
            ->assertViewHas('basi', false);

        $this->hasil($admin, $anggota, '2026-03-08', 6);                      // pemeriksaan baru, belum ada rekomendasi
        $this->actingAs($anggota)->get('/target')->assertViewHas('basi', true);
    }

    public function test_anggota_tidak_melihat_rekomendasi_orang_lain(): void
    {
        Http::fake(['ml.test/*' => Http::response([], 500)]);
        $admin = $this->buatAdmin();
        $saya = $this->buatAnggota($admin);
        [, $lain] = [null, $this->buatAnggota($admin)];
        $this->hasil($admin, $lain, '2026-02-01');
        TargetBentukBadan::aktifkan($lain->id_pengguna, 9);
        $this->actingAs($lain)->post('/target/rekomendasi');

        $this->actingAs($saya)->get('/target')->assertViewHas('rekomendasiTerbaru', null)->assertViewHas('riwayat', fn ($r) => count($r) === 0);
    }

    public function test_admin_melihat_rekomendasi_terbaru_komunitasnya_saja(): void
    {
        Http::fake(['ml.test/*' => Http::response([], 500)]);
        $adminA = $this->buatAdmin('a@test.id');
        $adminB = $this->buatAdmin('b@test.id');
        $a = $this->buatAnggota($adminA, ['nama' => 'Anggota Komunitas A']);
        $b = $this->buatAnggota($adminB, ['nama' => 'Anggota Komunitas B']);
        $this->buatAnggota($adminA, ['nama' => 'Belum Ada Rekomendasi']);

        foreach ([[$adminA, $a], [$adminB, $b]] as [$adm, $ang]) {
            $this->hasil($adm, $ang, '2026-02-01');
            TargetBentukBadan::aktifkan($ang->id_pengguna, 7);
            $this->actingAs($ang)->post('/target/rekomendasi');
        }

        $this->actingAs($adminA)->get('/admin/rekomendasi')->assertOk()
            ->assertSee('Anggota Komunitas A')->assertSee('Belum Ada Rekomendasi')->assertSee('Belum ada rekomendasi')
            ->assertDontSee('Anggota Komunitas B')
            ->assertSee('Kardio intensitas sedang dan latihan beban dasar');
    }

    public function test_hanya_anggota_yang_boleh_membuat_rekomendasi_dan_hanya_admin_melihat_p12(): void
    {
        Http::fake();
        $admin = $this->buatAdmin();
        $anggota = $this->buatAnggota($admin);

        $this->actingAs($admin)->post('/target/rekomendasi')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/rekomendasi')->assertForbidden();
        $this->post('/target/rekomendasi')->assertRedirect(route('login'));
    }
}