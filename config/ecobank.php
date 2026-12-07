<?php

/**
 * Konfigurasi terpusat aplikasi EcoBank agar tidak ditulis ulang di banyak controller/view.
 */
return [
    // Daftar wilayah kecamatan yang didukung saat pendaftaran dan edit profil.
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

    // Empat kategori utama sampah yang tampil di katalog harga dan filter.
    'kategori_sampah' => [
        'Plastik',
        'Kertas',
        'Logam',
        'Kaca',
    ],

    // Pilihan metode pencairan saldo: tunai di loket (Cash), transfer bank, atau e-wallet.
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

    // Batas minimal saldo yang dapat diajukan per penarikan (Rp).
    'minimal_penarikan' => 5000,

    // Batas minimal berat aktual per jenis sampah saat penimbangan pengurus (kg).
    'minimal_berat_kg' => 1,

    // Alamat dan jam layanan resmi untuk antar mandiri maupun pengambilan tunai Cash.
    'lokasi_bank_sampah' => [
        'nama' => 'Bank Sampah EcoBank Batam',
        'alamat' => 'Jl. Ahmad Yani, Kec. Batam Kota, Kota Batam, Kepulauan Riau',
        'jam_operasional' => 'Senin – Sabtu, 08.00 – 16.00 WIB',
        'telepon' => '0812-0000-0001',
        'maps_url' => 'https://maps.google.com/?q=Batam+Kota+Batam',
    ],
];
