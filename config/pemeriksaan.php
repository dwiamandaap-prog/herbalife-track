<?php

// Rentang wajar tiap parameter (FR-08). Dokumen tidak menyebut angka pastinya,
// jadi ini asumsi awal; ubah sesuai kebutuhan klien.
// 'langkah' < 1 berarti desimal (1 angka di belakang koma).
return [
    'parameter' => [
        'usia'             => ['label' => 'Usia',             'satuan' => 'tahun', 'min' => 1,   'max' => 120,  'langkah' => 1],
        'tinggi_badan'     => ['label' => 'Tinggi badan',     'satuan' => 'cm',    'min' => 100, 'max' => 250,  'langkah' => 0.1],
        'berat_badan'      => ['label' => 'Berat badan',      'satuan' => 'kg',    'min' => 20,  'max' => 300,  'langkah' => 0.1],
        'lemak_tubuh'      => ['label' => 'Lemak tubuh',      'satuan' => '%',     'min' => 1,   'max' => 70,   'langkah' => 0.1],
        'kadar_air'        => ['label' => 'Kadar air',        'satuan' => '%',     'min' => 20,  'max' => 80,   'langkah' => 0.1],
        'massa_otot'       => ['label' => 'Massa otot',       'satuan' => '%',     'min' => 10,  'max' => 80,   'langkah' => 0.1],
        'physique_rating'  => ['label' => 'Physique rating',  'satuan' => '1-9',   'min' => 1,   'max' => 9,    'langkah' => 1],
        'kalori_istirahat' => ['label' => 'Kalori istirahat', 'satuan' => 'kkal',  'min' => 500, 'max' => 5000, 'langkah' => 1],
        'usia_metabolisme' => ['label' => 'Usia metabolisme', 'satuan' => 'tahun', 'min' => 1,   'max' => 120,  'langkah' => 1],
        'massa_tulang'     => ['label' => 'Massa tulang',     'satuan' => 'kg',    'min' => 0.5, 'max' => 10,   'langkah' => 0.1],
        'lemak_perut'      => ['label' => 'Lemak perut',      'satuan' => 'level', 'min' => 1,   'max' => 59,   'langkah' => 1],
    ],
];