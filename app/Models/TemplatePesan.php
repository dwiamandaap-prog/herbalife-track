<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplatePesan extends Model
{
    protected $table = 'template_pesan';
    protected $primaryKey = 'id_template';
    public $timestamps = false;

    protected $fillable = ['id_komunitas', 'jenis', 'isi_template', 'diperbarui_pada'];

    protected function casts(): array
    {
        return ['diperbarui_pada' => 'datetime'];
    }

    public const PENANDA = ['nama', 'tanggal', 'waktu', 'lokasi'];

    public const BAWAAN = [
        'H-1' => 'Halo {nama}, besok ({tanggal}) pukul {waktu} ada pemeriksaan komposisi tubuh di {lokasi}. Mohon hadir tepat waktu ya.',
        'HARI-H' => 'Halo {nama}, hari ini ({tanggal}) pukul {waktu} pemeriksaan komposisi tubuh di {lokasi}. Sampai jumpa!',
    ];

    /** Template komunitas untuk satu jenis; dibuat dengan isi bawaan bila belum ada. */
    public static function untuk(int $idKomunitas, string $jenis): self
    {
        return static::firstOrCreate(
            ['id_komunitas' => $idKomunitas, 'jenis' => $jenis],
            ['isi_template' => self::BAWAAN[$jenis], 'diperbarui_pada' => now()],
        );
    }

    /** Pesan kesalahan bila isi tidak sah; null bila sah (isiValid). */
    public static function galatIsi(string $isi): ?string
    {
        $isi = trim($isi);

        if ($isi === '') {
            return 'Isi template wajib diisi.';
        }
        if (mb_strlen($isi) > 1000) {
            return 'Isi template terlalu panjang (maksimal 1000 karakter).';
        }

        preg_match_all('/\{([^{}]*)\}/', $isi, $cocok);
        foreach ($cocok[1] as $penanda) {
            if (! in_array($penanda, self::PENANDA, true)) {
                return 'Penanda {'.$penanda.'} tidak dikenal. Gunakan hanya {nama}, {tanggal}, {waktu}, dan {lokasi}.';
            }
        }

        foreach (self::PENANDA as $penanda) {
            if (! in_array($penanda, $cocok[1], true)) {
                return 'Template harus memuat penanda {'.$penanda.'}.';
            }
        }

        return null;
    }

    public static function isiValid(string $isi): bool
    {
        return self::galatIsi($isi) === null;
    }

    /** render(): mengganti penanda dengan nilai; penggantian tunggal, tidak rekursif. */
    public function render(array $nilai): string
    {
        $pasangan = [];
        foreach (self::PENANDA as $penanda) {
            $pasangan['{'.$penanda.'}'] = (string) ($nilai[$penanda] ?? '');
        }

        return strtr($this->isi_template, $pasangan);
    }

    public function ubahIsi(string $isi): void
    {
        $this->isi_template = trim($isi);
        $this->diperbarui_pada = now();
        $this->save();
    }
}