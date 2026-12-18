<?php

namespace App\Services;

use App\Models\HasilPemeriksaan;
use App\Models\Komunitas;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Agregat komunitas untuk dashboard (FR-25) dan ekspor analitik (FR-27).
 * Hanya anggota aktif di komunitas tersebut; data terhapus-lunak sudah otomatis tersaring model.
 */
class AnalitikService
{
    private function dasar(Komunitas $komunitas, ?string $awal = null, ?string $akhir = null): Builder
    {
        return HasilPemeriksaan::query()
            ->whereHas('anggota', fn ($q) => $q
                ->where('id_komunitas', $komunitas->id_komunitas)
                ->whereHas('pengguna', fn ($p) => $p->where('status_aktif', true)))
            ->when($awal, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '>=', $v))
            ->when($akhir, fn ($q, $v) => $q->whereDate('tanggal_pemeriksaan', '<=', $v));
    }

    /** getTerbaru: pemeriksaan terakhir tiap anggota, dengan kunci id_anggota. */
    public function terbaruPerAnggota(Komunitas $komunitas, ?string $awal = null, ?string $akhir = null): Collection
    {
        return $this->dasar($komunitas, $awal, $akhir)
            ->with('anggota.pengguna')
            ->orderByDesc('tanggal_pemeriksaan')
            ->orderByDesc('id_pemeriksaan')
            ->get()
            ->unique('id_anggota')
            ->keyBy('id_anggota');
    }

    /**
     * Rata-rata tiap parameter per tanggal pemeriksaan, urut tanggal naik.
     * Setiap elemen: ['tanggal' => Carbon, 'jumlah' => int, 'rata' => [parameter => float]].
     */
    public function rataRataPerTanggal(Komunitas $komunitas, ?string $awal = null, ?string $akhir = null): Collection
    {
        $parameter = array_keys(config('pemeriksaan.parameter'));

        return $this->dasar($komunitas, $awal, $akhir)
            ->orderBy('tanggal_pemeriksaan')
            ->get()
            ->groupBy(fn ($h) => $h->tanggal_pemeriksaan->toDateString())
            ->map(function (Collection $baris, string $tanggal) use ($parameter) {
                $rata = [];
                foreach ($parameter as $kolom) {
                    $rata[$kolom] = round($baris->avg(fn ($h) => (float) $h->{$kolom}), 1);
                }

                return ['tanggal' => Carbon::parse($tanggal), 'jumlah' => $baris->count(), 'rata' => $rata];
            })
            ->values();
    }

    /** Kartu ringkasan dashboard. Rata-rata dihitung dari pemeriksaan terakhir tiap anggota. */
    public function ringkasan(int $jumlahAnggotaAktif, Collection $terbaru): array
    {
        return [
            'anggota_aktif' => $jumlahAnggotaAktif,
            'rata_berat' => $terbaru->isEmpty() ? null : round($terbaru->avg(fn ($h) => (float) $h->berat_badan), 1),
            'rata_lemak' => $terbaru->isEmpty() ? null : round($terbaru->avg(fn ($h) => (float) $h->lemak_tubuh), 1),
            'terakhir' => $terbaru->isEmpty() ? null : $terbaru->max(fn ($h) => $h->tanggal_pemeriksaan),
        ];
    }
}