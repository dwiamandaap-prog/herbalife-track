<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu periode keanggotaan: dari tanggal aktif sampai tanggal nonaktif (null = masih berjalan). */
class PeriodeKeanggotaan extends Model
{
    protected $table = 'periode_keanggotaan';
    protected $primaryKey = 'id_periode';
    public $timestamps = false;

    protected $fillable = ['id_anggota', 'tanggal_aktif', 'tanggal_nonaktif'];

    protected function casts(): array
    {
        return ['tanggal_aktif' => 'date', 'tanggal_nonaktif' => 'date'];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_pengguna');
    }

    public function berjalan(): bool
    {
        return $this->tanggal_nonaktif === null;
    }
}