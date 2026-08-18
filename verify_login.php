<?php
require 'config/database.php';
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$stmt = $pdo->query('SELECT id, username, nombre, password_hash, rol_id, activo FROM usuarios');
print_r($stmt->fetchAll());

// Test password
$hash = '$2y$10$P9W9pLJQdn8WefocBTwFQeYBX5/blI5ZuIDcfBrkp.MR/XxRN/Hnu';
echo "Password 'admin': " . (password_verify('admin', $hash) ? 'OK' : 'FAIL') . "\n";
echo "Password '123456': " . (password_verify('123456', $hash) ? 'OK' : 'FAIL') . "\n";
echo "Password 'admin123': " . (password_verify('admin123', $hash) ? 'OK' : 'FAIL') . "\n";