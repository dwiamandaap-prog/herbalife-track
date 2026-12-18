<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil pemeriksaan komposisi tubuh per anggota per sesi.
 * Soft delete memakai kolom status_hapus (FR-10): data yang "dihapus"
 * tidak tampil di riwayat/grafik tetapi tetap ada di basis data.
 */
class HasilPemeriksaan extends Model
{
    protected $table = 'hasil_pemeriksaan';
    protected $primaryKey = 'id_pemeriksaan';
    public $timestamps = false;

    protected $fillable = [
        'id_anggota', 'id_admin', 'id_jadwal', 'tanggal_pemeriksaan',
        'usia', 'tinggi_badan', 'berat_badan', 'lemak_tubuh', 'kadar_air', 'massa_otot',
        'physique_rating', 'kalori_istirahat', 'usia_metabolisme', 'massa_tulang', 'lemak_perut',
        'status_hapus',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pemeriksaan' => 'date',
            'tinggi_badan' => 'decimal:1',
            'berat_badan' => 'decimal:1',
            'lemak_tubuh' => 'decimal:1',
            'kadar_air' => 'decimal:1',
            'massa_otot' => 'decimal:1',
            'massa_tulang' => 'decimal:1',
            'status_hapus' => 'boolean',
        ];
    }

    /** Semua query otomatis mengabaikan data yang sudah dihapus-lunak. */
    protected static function booted(): void
    {
        static::addGlobalScope('belum_dihapus', function (Builder $q) {
            $q->where('hasil_pemeriksaan.status_hapus', false);
        });
    }

    /** Untuk keperluan audit/pemulihan: sertakan data terhapus. */
    public function scopeTermasukDihapus(Builder $q): Builder
    {
        return $q->withoutGlobalScope('belum_dihapus');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_pengguna');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }

    /** hapusLunak() pada SD-03. */
    public function hapusLunak(): void
    {
        $this->status_hapus = true;
        $this->save();
    }
}