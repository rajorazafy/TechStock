<?php

return [
    'app' => [
        'env' => 'development',
        'debug' => true,
        'base_url' => '/',
        'public_url' => '',
        'timezone' => 'Indian/Antananarivo',
    ],
    'database' => [
        'driver' => 'sqlite',
        'host' => 'localhost',
        'dbname' => '',
        'user' => '',
        'password' => '',
        'file_path' => __DIR__ . '/../../database/techstock.sqlite',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'prefix' => 'techstock_sess_',
        'save_path' => null,
    ],
    'pagination' => [
        'per_page' => 10,
    ],
];
