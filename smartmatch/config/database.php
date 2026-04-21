<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartmatch_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_URL', 'http://localhost/smartmatch/');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/smartmatch/uploads/');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>