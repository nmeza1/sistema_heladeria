<?php
date_default_timezone_set('America/Lima');
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'heladeria_db');

// Base URL automatica (funciona en subcarpeta /sistema-heladeria/ y en raiz /)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = dirname($scriptName);
define('BASE_URL', rtrim($basePath, '/') . '/');

function asset($path) {
    return BASE_URL . ltrim($path, '/');
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $GLOBALS['pdo'] = $pdo;
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Error de conexion: " . $e->getMessage()]));
}
