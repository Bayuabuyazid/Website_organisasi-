<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('PAC_DB_HOST') ?: 'localhost';
$user = getenv('PAC_DB_USER');
$password = getenv('PAC_DB_PASSWORD');
$database = getenv('PAC_DB_NAME') ?: 'website_pac';

if (!is_string($user) || $user === '' || !is_string($password) || $password === '') {
    throw new RuntimeException('Konfigurasi PAC_DB_USER dan PAC_DB_PASSWORD wajib diatur.');
}

$koneksi = mysqli_connect($host, $user, $password, $database);
mysqli_set_charset($koneksi, 'utf8mb4');