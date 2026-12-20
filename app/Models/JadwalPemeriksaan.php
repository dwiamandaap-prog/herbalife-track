<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPemeriksaan extends Model
{
    protected $table = 'jadwal_pemeriksaan';
    protected $primaryKey = 'id_jadwal';
    public $timestamps = false;

    protected $fillable = ['id_komunitas', 'tanggal', 'waktu', 'lokasi', 'jenis_jadwal', 'tanggal_default'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function komunitas(): BelongsTo
    {
        return $this->belongsTo(Komunitas::class, 'id_komunitas', 'id_komunitas');
    }

    public function pengingat(): HasMany
    {
        return $this->hasMany(PengingatJadwal::class, 'id_jadwal', 'id_jadwal');
    }

    /** "06:00" dari kolom TIME "06:00:00". */
    public function waktuTampil(): string
    {
        return substr((string) $this->waktu, 0, 5);
    }
}