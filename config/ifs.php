<?php

return [
    /*
    |--------------------------------------------------------------------------
    | IFS Entegrasyon Sürücüsü (Driver)
    |--------------------------------------------------------------------------
    | 'gateway': IFS Access Provider (.NET native client kütüphanesi)
    | 'api': IFS REST / Aurena OData API (Resmi API hazır olduğunda)
    */
    'driver' => env('IFS_DRIVER', 'gateway'),

    /*
    |--------------------------------------------------------------------------
    | IFS Bağlantı Parametreleri
    |--------------------------------------------------------------------------
    */
    'host' => env('IFS_HOST', 'https://ifs.example.local:48080'),
    'username' => env('IFS_USERNAME', 'OpsDock'),
    'password' => env('IFS_PASSWORD', 'Ys.77100*'),
    'ignore_cert' => env('IFS_IGNORE_CERT', true),

    /*
    |--------------------------------------------------------------------------
    | Kütüphane ve Çalıştırma Yolları
    |--------------------------------------------------------------------------
    */
    'bin_path' => env('IFS_BIN_PATH', app_path('Services/Ifs/bin')),
    'powershell_path' => env('IFS_POWERSHELL_PATH', 'powershell.exe'),
];
