<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Titik kantor untuk validasi absensi
    |--------------------------------------------------------------------------
    |
    | Koordinat dan radius ini dipakai untuk menghitung jarak (Haversine)
    | antara lokasi GPS karyawan dan lokasi kantor. Ubah lewat .env tanpa
    | menyentuh kode. Radius dalam satuan meter.
    |
    */

    'office' => [
        'name' => env('HRIS_OFFICE_NAME', 'Kantor Pusat'),
        'latitude' => (float) env('HRIS_OFFICE_LAT', -6.1753924),
        'longitude' => (float) env('HRIS_OFFICE_LNG', 106.8271528),
        'radius' => (int) env('HRIS_OFFICE_RADIUS', 100),
    ],

];
