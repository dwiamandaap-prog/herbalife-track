<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * UC-04: mengirim email tautan pembuatan password lewat API Brevo
 * (POST https://api.brevo.com/v3/smtp/email).
 */
class PasswordMailer
{
    public function kirim(Pengguna $pengguna, string $tokenAsli): bool
    {
        $tautan = route('password.awal', ['token' => $tokenAsli]);
        $apiKey = config('herbalife.brevo.api_key');

        if (empty($apiKey)) {
            // Tanpa API key: tautan dicatat di log supaya bisa diuji saat development.
            Log::warning('BREVO_API_KEY kosong; tautan password dicatat saja.', [
                'email' => $pengguna->email,
                'tautan' => $tautan,
            ]);

            return app()->environment('local');
        }

        try {
            $respons = Http::withHeaders([
                'api-key' => $apiKey,
                'accept' => 'application/json',
            ])->timeout(15)->post(config('herbalife.brevo.endpoint'), [
                'sender' => [
                    'name' => config('herbalife.brevo.sender_name'),
                    'email' => config('herbalife.brevo.sender_email'),
                ],
                'to' => [['email' => $pengguna->email, 'name' => $pengguna->nama]],
                'subject' => 'Buat password akun HerbaLife Track',
                'htmlContent' => view('emails.atur-password', [
                    'nama' => $pengguna->nama,
                    'tautan' => $tautan,
                    'jam' => config('herbalife.token_ttl_jam'),
                ])->render(),
            ]);

            if ($respons->failed()) {
                Log::error('Brevo menolak pengiriman email.', [
                    'status' => $respons->status(),
                    'body' => $respons->body(),
                ]);
            }

            return $respons->successful();
        } catch (Throwable $e) {
            Log::error('Gagal menghubungi Brevo: '.$e->getMessage());

            return false;
        }
    }
}
