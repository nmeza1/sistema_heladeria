<?php
require 'config/database.php';
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

// Test login manually
$username = 'admin';
$password = 'admin';

$stmt = $pdo->prepare(
    "SELECT id, nombre, username, password_hash, rol_id 
     FROM usuarios 
     WHERE (username = ? OR email = ?) AND activo = 1"
);
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if ($user) {
    echo "Usuario encontrado: "User found: " . $user['username'] . "\n";
    echo "Password verify: " . (password_verify($password, $user['password_hash']) ? 'OK' : 'FAIL') . "\n";
    echo "Hash: " . $user['password_hash'] . "\n";
} else {
    echo "User NOT found\n";
}