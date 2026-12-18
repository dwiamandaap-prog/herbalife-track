<?php

namespace App\Models;

use App\Support\NomorWhatsapp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengingat untuk satu anggota pada satu sesi. Status mengikuti SM-01:
 * belum_dikirim ⇄ sudah_dikirim / dilewati; tanggal terlewat → kedaluwarsa.
 */
class PengingatJadwal extends Model
{
    protected $table = 'pengingat_jadwal';
    protected $primaryKey = 'id_pengingat';
    public $timestamps = false;

    protected $fillable = [
        'id_jadwal', 'id_anggota', 'id_admin', 'id_template', 'jenis', 'isi_pesan', 'status_kirim', 'waktu_status',
    ];

    protected function casts(): array
    {
        return ['waktu_status' => 'datetime'];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPemeriksaan::class, 'id_jadwal', 'id_jadwal');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_pengguna');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplatePesan::class, 'id_template', 'id_template');
    }

    /** Tautan wa.me berisi nomor dan pesan; null bila nomor tidak valid (alur eksepsi 5a). */
    public function buatTautanWhatsApp(): ?string
    {
        $nomor = $this->anggota?->nomor_whatsapp;

        return NomorWhatsapp::valid($nomor) ? NomorWhatsapp::tautan($nomor, $this->isi_pesan) : null;
    }

    /** belum_dikirim / dilewati → sudah_dikirim. */
    public function tandaiTerkirim(Pengguna $admin): bool
    {
        if (! in_array($this->status_kirim, ['belum_dikirim', 'dilewati'], true)) {
            return false;
        }

        $this->update([
            'status_kirim' => 'sudah_dikirim',
            'id_admin' => $admin->id_pengguna,
            'waktu_status' => now(),
        ]);

        return true;
    }

    /** belum_dikirim → dilewati. */
    public function tandaiDilewati(Pengguna $admin): bool
    {
        if ($this->status_kirim !== 'belum_dikirim') {
            return false;
        }

        $this->update([
            'status_kirim' => 'dilewati',
            'id_admin' => $admin->id_pengguna,
            'waktu_status' => now(),
        ]);

        return true;
    }

    /** sudah_dikirim / dilewati → belum_dikirim (jadwal diubah admin). */
    public function resetBelumDikirim(): void
    {
        $this->update(['status_kirim' => 'belum_dikirim', 'waktu_status' => now()]);
    }
}