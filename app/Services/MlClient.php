<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Klien HTTP untuk service ML. Semua method mengembalikan null bila layanan tidak dikonfigurasi,
 * tidak terjangkau, atau menolak permintaan — pemanggil wajib menyiapkan fallback.
 */
class MlClient
{
    public function terkonfigurasi(): bool
    {
        return filled(config('ml.url')) && filled(config('ml.api_key'));
    }

    public function rekomendasi(array $data): ?array
    {
        return $this->kirim('/v1/rekomendasi', $data);
    }

    public function prediksiPhysique(array $data): ?array
    {
        return $this->kirim('/v1/prediksi/physique', $data);
    }

    public function prediksiTren(array $data): ?array
    {
        return $this->kirim('/v1/prediksi/tren', $data);
    }

    private function kirim(string $jalur, array $data): ?array
    {
        if (! $this->terkonfigurasi()) {
            return null;
        }

        try {
            $respons = $this->permintaan()->post($jalur, $data);

            if ($respons->successful()) {
                return $respons->json();
            }

            Log::warning('Layanan ML menolak permintaan.', [
                'jalur' => $jalur, 'status' => $respons->status(), 'body' => $respons->body(),
            ]);
        } catch (Throwable $e) {
            Log::warning("Layanan ML tidak dapat dihubungi ({$jalur}): ".$e->getMessage());
        }

        return null;
    }

    private function permintaan(): PendingRequest
    {
        $permintaan = Http::baseUrl(rtrim((string) config('ml.url'), '/'))
            ->withHeaders(['X-API-Key' => (string) config('ml.api_key')])
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('ml.connect_timeout'))
            ->timeout((int) config('ml.timeout'));

        if ((int) config('ml.percobaan') > 1) {
            // Ulangi hanya untuk gangguan jaringan / error server, bukan untuk validasi 4xx.
            $permintaan = $permintaan->retry(
                (int) config('ml.percobaan'),
                (int) config('ml.jeda_ms'),
                fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
                throw: false,
            );
        }

        return $permintaan;
    }
}