<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aturan pemetaan rentang gap score ke jenis dan porsi olahraga (data acuan, dapat diubah klien). */
class AturanRekomendasi extends Model
{
    protected $table = 'aturan_rekomendasi';
    protected $primaryKey = 'id_aturan';
    public $timestamps = false;

    protected $fillable = ['kategori_gap', 'gap_min', 'gap_max', 'jenis_olahraga', 'porsi'];

    /** cariUntukGap(): aturan yang rentangnya memuat gap tersebut, atau null. */
    public static function cariUntukGap(int $gap): ?self
    {
        return static::where('gap_min', '<=', $gap)->where('gap_max', '>=', $gap)->orderBy('gap_min')->first();
    }
}