<?php

return [
    'nama' => env('APP_NAME', 'Almufidz Sablon'),

    'pembayaran' => [
        'bank' => env('TOKO_BANK', 'BCA'),
        'rekening' => env('TOKO_REKENING', '1234567890'),
        'atas_nama' => env('TOKO_ATAS_NAMA', 'Almufidz Sablon'),
    ],

    'ukuran' => ['S', 'M', 'L', 'XL', 'XXL'],

    'kategori_default' => ['Kaos', 'Polo', 'Hoodie', 'Jaket', 'Lainnya'],

    'upload' => [
        'foto_max_kb' => 10240,
        'desain_max_kb' => 10240,
        'bukti_max_kb' => 10240,
    ],
];
