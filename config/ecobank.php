<?php

/**
 * Konfigurasi terpusat aplikasi EcoBank agar tidak ditulis ulang di banyak controller/view.
 */
return [
    'kecamatan' => [
        'Batam Kota',
        'Batu Aji',
        'Batu Ampar',
        'Belakang Padang',
        'Bengkong',
        'Bulang',
        'Galang',
        'Lubuk Baja',
        'Nongsa',
        'Sagulung',
        'Sei Beduk',
        'Sekupang',
    ],

    'kategori_sampah' => [
        'Plastik',
        'Kertas',
        'Logam',
        'Kaca',
    ],

    'metode_penarikan' => [
        'Cash',
        'BCA',
        'BRI',
        'BNI',
        'Mandiri',
        'BTN',
        'DANA',
        'GoPay',
        'OVO',
        'ShopeePay',
        'LinkAja',
    ],

    'minimal_penarikan' => 5000,

    'minimal_berat_kg' => 1,
];
