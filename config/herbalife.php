<?php

return [
    // Masa berlaku tautan pembuatan password (jam). Dokumen tidak menentukan; default 24 jam.
    'token_ttl_jam' => (int) env('PASSWORD_TOKEN_TTL_JAM', 24),

    // Email pembuatan password dikirim lewat API Brevo (FR-02).
    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
        'endpoint' => env('BREVO_ENDPOINT', 'https://api.brevo.com/v3/smtp/email'),
        'sender_email' => env('BREVO_SENDER_EMAIL', 'no-reply@example.com'),
        'sender_name' => env('BREVO_SENDER_NAME', 'HerbaLife Track'),
    ],
];
