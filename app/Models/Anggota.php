<?php

namespace App\Models;

use App\Support\NomorWhatsapp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data khusus anggota (subclass Anggota). Kunci utama = pengguna.id_pengguna.
 */
class Anggota extends Model
{
    protected $table = 'anggota';
    protected $primaryKey = 'id_pengguna';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id_pengguna', 'id_komunitas', 'tanggal_lahir', 'jenis_kelamin', 'nomor_whatsapp'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function komunitas(): BelongsTo
    {
        return $this->belongsTo(Komunitas::class, 'id_komunitas', 'id_komunitas');
    }

    /** nomorValid(): dipakai pada fase pengingat WhatsApp (tombol kirim). */
    public function nomorValid(): bool
    {
        return NomorWhatsapp::valid($this->nomor_whatsapp);
    }
}
