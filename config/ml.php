<?php

return [
    // Alamat dan kunci service ML (Railway). Kosong = fitur ML nonaktif, Laravel memakai aturan dasar.
    'url' => env('ML_API_URL'),
    'api_key' => env('ML_API_KEY'),

    // Server gratis bisa "tidur": panggilan pertama dapat memakan waktu lama.
    'timeout' => (int) env('ML_TIMEOUT', 60),
    'connect_timeout' => (int) env('ML_CONNECT_TIMEOUT', 30),

    // Jumlah percobaan total (1 = tanpa ulang). Menaikkan angka ini melipatgandakan waktu tunggu terburuk.
    'percobaan' => (int) env('ML_PERCOBAAN', 1),
    'jeda_ms' => (int) env('ML_JEDA_MS', 2000),
];