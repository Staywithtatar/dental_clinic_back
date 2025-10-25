<?php

return [
    'database' => [
        'host' => 'localhost',
        'database' => 'dental_clinic',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    ],
    'jwt_secret' => 'dental_clinic_secret_key_2024'
];
