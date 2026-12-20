<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Akun login untuk admin dan anggota (superclass Pengguna, tabel `pengguna`).
 */
class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;

    protected $fillable = [
        'nama', 'email', 'password_hash', 'peran', 'status_aktif',
        'token_password', 'token_kedaluwarsa',
    ];

    protected $hidden = ['password_hash', 'token_password'];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'token_kedaluwarsa' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    // --- Penyesuaian Authenticatable untuk nama kolom kustom -------------

    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return ''; // fitur "ingat saya" tidak dipakai
    }

    // --- Relasi ------------------------------------------------------------

    public function anggota(): HasOne
    {
        return $this->hasOne(Anggota::class, 'id_pengguna', 'id_pengguna');
    }

    public function komunitasDikelola(): HasOne
    {
        return $this->hasOne(Komunitas::class, 'id_admin', 'id_pengguna');
    }

    // --- Peran & status (SM-02) -------------------------------------------

    public function adalahAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    /** nonaktif | menunggu_password | aktif */
    public function statusAkun(): string
    {
        if (! $this->status_aktif) {
            return 'nonaktif';
        }

        return $this->password_hash === null ? 'menunggu_password' : 'aktif';
    }

    /**
     * buatTokenPassword(): membuat token acak. Yang disimpan di basis data
     * hanya hash SHA-256; token asli hanya ada pada tautan email.
     * Penyimpanan ke DB dilakukan oleh pemanggil (save()).
     */
    public function buatTokenPassword(): string
    {
        $token = Str::random(64);

        $this->token_password = hash('sha256', $token);
        $this->token_kedaluwarsa = now()->addHours((int) config('herbalife.token_ttl_jam'));

        return $token;
    }

    public static function dariToken(string $token): ?self
    {
        return static::where('token_password', hash('sha256', $token))->first();
    }

    public function tokenMasihBerlaku(): bool
    {
        return $this->token_password !== null
            && $this->token_kedaluwarsa !== null
            && $this->token_kedaluwarsa->isFuture();
    }

    /** aturPassword(): menyimpan password baru dan menghanguskan token. */
    public function aturPassword(string $passwordBaru): void
    {
        $this->password_hash = $passwordBaru; // di-hash oleh cast
        $this->token_password = null;
        $this->token_kedaluwarsa = null;
        $this->save();
    }

        public function aktifkan(): void
    {
        $this->status_aktif = true;
        $this->save();
    }
    
    public function nonaktifkan(): void
    {
        $this->status_aktif = false;
        $this->save();
    }
}
