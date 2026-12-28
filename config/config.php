<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(E_ALL);

// Application
define('APP_NAME', 'Fishpa Certificate');
define('BASE_PATH', dirname(__DIR__));

// Check if running on localhost / local environment
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = in_array($httpHost, ['localhost', '127.0.0.1', '::1']) || strpos($httpHost, 'localhost:') === 0;

if ($isLocal) {
    define('SITE_URL', 'http://localhost/fishpa_certificate/');

    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_DATABASE', 'fishpa_certificate');
} else {
    define('SITE_URL', 'https://newcrm.oceanhub.co.in/');

    define('DB_HOST', 'localhost');
    define('DB_USER', 'jrosvllq_newcrm_26_09');      
    define('DB_PASS', '9s4sreIC!zV4mfh_');  
    define('DB_DATABASE', 'jrosvllq_newcrm_26_09');   
}

$base_url = SITE_URL;

$conn = mysqli_connect(
    DB_HOST,
    DB_USER,
    DB_PASS,
    DB_DATABASE
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
