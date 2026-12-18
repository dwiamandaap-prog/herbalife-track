<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Komunitas extends Model
{
    protected $table = 'komunitas';
    protected $primaryKey = 'id_komunitas';
    public $timestamps = false;

    protected $fillable = ['nama_komunitas', 'id_admin', 'hari_default', 'jam_default', 'lokasi'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(Anggota::class, 'id_komunitas', 'id_komunitas');
    }
}
