<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan laporan yang diekspor pengguna (tabel `laporan`). */
class Laporan extends Model
{
    protected $table = 'laporan';
    protected $primaryKey = 'id_laporan';
    public $timestamps = false;

    protected $fillable = [
        'id_pengguna', 'id_anggota', 'jenis_laporan', 'format',
        'rentang_awal', 'rentang_akhir', 'tanggal_dibuat',
    ];

    protected function casts(): array
    {
        return [
            'rentang_awal' => 'date',
            'rentang_akhir' => 'date',
            'tanggal_dibuat' => 'datetime',
        ];
    }
}