<?php
/**
 * App configuration.
 * XAMPP defaults: root / no password. Change here if your setup differs.
 */

return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'astro_dark',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'csv'      => __DIR__ . '/../wc-product-export-14-7-2026-1784019842317.csv',
    'per_page' => 24,
];
