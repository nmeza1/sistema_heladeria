<?php
require 'config/database.php';
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$newHash = password_hash('admin', PASSWORD_DEFAULT);
echo "New hash: $newHash\n";
$stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE username = 'admin'");
$stmt->execute([$newHash]);
echo "Updated: " . $stmt->rowCount() . " rows\n";

// Verify
$stmt = $pdo->query("SELECT password_hash FROM usuarios WHERE username = 'admin'");
$user = $stmt->fetch();
echo "Verify 'admin': " . (password_verify('admin', $user['password_hash']) ? 'OK' : 'FAIL') . "\n";