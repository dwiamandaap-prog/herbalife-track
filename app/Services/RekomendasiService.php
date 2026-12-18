<?php

namespace App\Services;

use App\Models\AturanRekomendasi;
use App\Models\Anggota;
use App\Models\HasilPemeriksaan;
use App\Models\Pengguna;
use App\Models\Rekomendasi;
use App\Models\TargetBentukBadan;
use Illuminate\Support\Str;

/**
 * UC-18: gap score → aturan (lokal, selalu tersedia) + analisis ML (opsional).
 * Bila ML gagal, rekomendasi tetap dibuat dari aturan dasar.
 */
class RekomendasiService
{
    public function __construct(private MlClient $ml)
    {
    }

    /**
     * @return array{status: string, rekomendasi?: Rekomendasi, ml?: bool, perkiraan_rating?: ?array, proyeksi?: array}
     *   status: ok | tanpa_pemeriksaan | tanpa_target | tanpa_aturan
     */
    public function buat(Pengguna $pengguna): array
    {
        $id = $pengguna->id_pengguna;
        $anggota = Anggota::findOrFail($id);

        $hasil = HasilPemeriksaan::where('id_anggota', $id)
            ->orderByDesc('tanggal_pemeriksaan')->orderByDesc('id_pemeriksaan')->first();
        if (! $hasil) {
            return ['status' => 'tanpa_pemeriksaan'];
        }

        $target = TargetBentukBadan::aktifDari($id);
        if (! $target) {
            return ['status' => 'tanpa_target'];
        }

        $rating = (int) $hasil->physique_rating;
        $gap = TargetBentukBadan::gap($rating, $target->physique_target);

        $aturan = AturanRekomendasi::cariUntukGap($gap);
        if (! $aturan) {
            return ['status' => 'tanpa_aturan'];
        }

        // Panggilan pertama menentukan: bila gagal, panggilan lain dilewati agar pengguna tidak
        // menunggu timeout berkali-kali.
        $ml = $this->ml->rekomendasi([
            'physique_rating' => $rating,
            'physique_target' => $target->physique_target,
            'jenis_kelamin' => $anggota->jenis_kelamin,
            'usia' => (int) $hasil->usia,
            'lemak_tubuh' => (float) $hasil->lemak_tubuh,
            'massa_otot' => (float) $hasil->massa_otot,
            'lemak_perut' => (int) $hasil->lemak_perut,
        ]);

        $alasan = "Rating terkini {$rating}, target {$target->physique_target}: selisih {$gap} (kategori {$aturan->kategori_gap}).";
        $alasan .= $ml
            ? ' '.$ml['fokus_teks']
            : ' Saran dasar berbasis aturan (layanan analisis sedang tidak tersedia).';

        // Satu rekomendasi per pasangan (target, pemeriksaan); klik ulang hanya menyegarkannya.
        $rekomendasi = Rekomendasi::updateOrCreate(
            ['id_target' => $target->id_target, 'id_pemeriksaan' => $hasil->id_pemeriksaan],
            [
                'id_aturan' => $aturan->id_aturan,
                'gap_score' => $gap,
                'alasan' => Str::limit($alasan, 252, '...'), // kolom VARCHAR(255)
                'tanggal_dibuat' => now(),
            ],
        );

        return [
            'status' => 'ok',
            'rekomendasi' => $rekomendasi->load('aturan'),
            'ml' => $ml !== null,
            'perkiraan_rating' => $ml ? $this->perkiraanRating($anggota, $hasil) : null,
            'proyeksi' => $ml ? $this->proyeksi($id) : [],
        ];
    }

    private function perkiraanRating(Anggota $anggota, HasilPemeriksaan $h): ?array
    {
        $r = $this->ml->prediksiPhysique([
            'jenis_kelamin' => $anggota->jenis_kelamin,
            'usia' => (int) $h->usia,
            'tinggi_badan' => (float) $h->tinggi_badan,
            'berat_badan' => (float) $h->berat_badan,
            'lemak_tubuh' => (float) $h->lemak_tubuh,
            'kadar_air' => (float) $h->kadar_air,
            'massa_otot' => (float) $h->massa_otot,
            'kalori_istirahat' => (int) $h->kalori_istirahat,
            'usia_metabolisme' => (int) $h->usia_metabolisme,
            'massa_tulang' => (float) $h->massa_tulang,
            'lemak_perut' => (int) $h->lemak_perut,
        ]);

        return $r ? [
            'rating' => (int) $r['physique_rating'],
            'kepercayaan' => (float) $r['kepercayaan'],
            'tercatat' => (int) $h->physique_rating,
        ] : null;
    }

    /** Proyeksi 4 sesi ke depan untuk berat dan lemak; butuh minimal 3 pemeriksaan. */
    private function proyeksi(int $idAnggota): array
    {
        $baris = HasilPemeriksaan::where('id_anggota', $idAnggota)
            ->orderByDesc('tanggal_pemeriksaan')->orderByDesc('id_pemeriksaan')
            ->limit(12)->get()
            ->sortBy(fn ($h) => $h->tanggal_pemeriksaan->timestamp)->values();

        if ($baris->count() < 3) {
            return [];
        }

        $hasil = [];
        foreach (['berat_badan', 'lemak_tubuh'] as $parameter) {
            $r = $this->ml->prediksiTren([
                'parameter' => $parameter,
                'langkah' => 4,
                'riwayat' => $baris->map(fn ($h) => [
                    'tanggal' => $h->tanggal_pemeriksaan->toDateString(),
                    'nilai' => (float) $h->{$parameter},
                ])->all(),
            ]);
            if ($r) {
                $hasil[$parameter] = $r;
            }
        }

        return $hasil;
    }
}