<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Rekomendasi extends Model
{
    protected $table = 'rekomendasi';
    protected $primaryKey = 'id_rekomendasi';
    public $timestamps = false;

    protected $fillable = ['id_target', 'id_pemeriksaan', 'id_aturan', 'gap_score', 'alasan', 'tanggal_dibuat'];

    protected function casts(): array
    {
        return ['tanggal_dibuat' => 'datetime'];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(TargetBentukBadan::class, 'id_target', 'id_target');
    }

    /** Tetap terbaca walau pemeriksaannya kemudian dihapus-lunak. */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(HasilPemeriksaan::class, 'id_pemeriksaan', 'id_pemeriksaan')->withoutGlobalScopes();
    }

    public function aturan(): BelongsTo
    {
        return $this->belongsTo(AturanRekomendasi::class, 'id_aturan', 'id_aturan');
    }

    /** getRiwayat(): terbaru di atas. */
    public static function riwayat(int $idAnggota, int $batas = 10): Collection
    {
        return static::with(['target', 'aturan'])
            ->whereHas('target', fn ($q) => $q->where('id_anggota', $idAnggota))
            ->orderByDesc('tanggal_dibuat')->orderByDesc('id_rekomendasi')
            ->limit($batas)
            ->get();
    }

    /** getTerbaruPerAnggota(): kunci = id_anggota. */
    public static function terbaruPerAnggota(array $idAnggota): Collection
    {
        return static::with(['target', 'aturan'])
            ->whereHas('target', fn ($q) => $q->whereIn('id_anggota', $idAnggota))
            ->orderByDesc('tanggal_dibuat')->orderByDesc('id_rekomendasi')
            ->get()
            ->unique(fn ($r) => $r->target->id_anggota)
            ->keyBy(fn ($r) => $r->target->id_anggota);
    }
}