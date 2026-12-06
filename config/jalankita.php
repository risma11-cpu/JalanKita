<?php

return [

    // Akun admin pertama, dibuat oleh AdminSeeder. Isi di file .env.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin JalanKita'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'photo' => [
        'max_count' => 5,
        'max_kb' => 5120, // 5 MB per foto, sesuai desain
    ],

    // Titik tengah awal peta (Kabupaten Pidie).
    'map' => [
        'lat' => 5.2500,
        'lng' => 95.9500,
        'zoom' => 10,
    ],

    // Batas wilayah peta dan titik laporan (Kabupaten Pidie). Samakan dengan PIDIE_BOUNDS di resources/js/app.js.
    'bounds' => ['south' => 4.70, 'north' => 5.60, 'west' => 95.50, 'east' => 96.50],

    // 23 kecamatan di Kabupaten Pidie.
    'districts' => [
        'Batee', 'Delima', 'Geumpang', 'Glumpang Baro', 'Glumpang Tiga',
        'Grong-Grong', 'Indrajaya', 'Kembang Tanjong', 'Keumala', 'Kota Sigli',
        'Mane', 'Mila', 'Muara Tiga', 'Mutiara', 'Mutiara Timur', 'Padang Tiji',
        'Peukan Baro', 'Pidie', 'Sakti', 'Simpang Tiga', 'Tangse', 'Tiro/Truseb',
        'Titeue',
    ],

];