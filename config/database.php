<?php
/**
 * Database Configuration
 * Sistem Permohonan Program PGB Berkarya
 *
 * Compatible dengan MySQL 5.7+ / MariaDB 10.2+
 */

declare(strict_types=1);

return [
    'host'      => 'localhost',
    'dbname'    => 'pgb_berkarya',
    'username'  => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'options'   => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]
];
