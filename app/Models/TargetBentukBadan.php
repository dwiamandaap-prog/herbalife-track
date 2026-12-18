<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Target physique rating pilihan anggota. Satu target aktif per anggota (FR-20). */
class TargetBentukBadan extends Model
{
    protected $table = 'target_bentuk_badan';
    protected $primaryKey = 'id_target';
    public $timestamps = false;

    protected $fillable = ['id_anggota', 'physique_target', 'status_aktif', 'tanggal_dipilih'];

    protected function casts(): array
    {
        return [
            'physique_target' => 'integer',
            'status_aktif' => 'boolean',
            'tanggal_dipilih' => 'date',
        ];
    }

    /** getAktif() */
    public static function aktifDari(int $idAnggota): ?self
    {
        return static::where('id_anggota', $idAnggota)
            ->where('status_aktif', true)
            ->orderByDesc('id_target')
            ->first();
    }

    /** nonaktifkanLama() + aktifkan(): target lama dinonaktifkan, yang baru dibuat aktif. */
    public static function aktifkan(int $idAnggota, int $physiqueTarget): self
    {
        return DB::transaction(function () use ($idAnggota, $physiqueTarget) {
            static::where('id_anggota', $idAnggota)->where('status_aktif', true)->update(['status_aktif' => false]);

            return static::create([
                'id_anggota' => $idAnggota,
                'physique_target' => $physiqueTarget,
                'status_aktif' => true,
                'tanggal_dipilih' => today()->toDateString(),
            ]);
        });
    }

    /** Selisih mutlak target dan physique rating terkini. */
    public static function gap(int $rating, int $target): int
    {
        return abs($target - $rating);
    }

    /** Kedekatan 0–100%: 100 bila sama; 0 bila selisih maksimum skala 1–9 (8). */
    public static function kedekatan(int $rating, int $target): int
    {
        return (int) round((1 - self::gap($rating, $target) / 8) * 100);
    }
}