<?php

return [
    // MET Norway требует название приложения и контакт. Ключ не нужен
    'user_agent' => env('WEATHER_USER_AGENT', 'MangystauMG/1.0 https://mangystau.apiapp.kz'),
    'timezone' => 'Asia/Aqtau',
    // Координаты приблизительные: уточнить у заказчика
    'places' => [
        'aktau' => ['name_ru' => 'Актау', 'name_kz' => 'Ақтау', 'lat' => 43.65, 'lon' => 51.17],
        'kalamkas' => ['name_ru' => 'Каламкас', 'name_kz' => 'Қаламқас', 'lat' => 45.38, 'lon' => 51.93],
        'zhetybai' => ['name_ru' => 'Жетыбай', 'name_kz' => 'Жетібай', 'lat' => 43.59, 'lon' => 52.11],
    ],
];
