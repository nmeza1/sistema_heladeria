<?php
require_once __DIR__ . '/config/database.php';
global $pdo;
echo "DB_NAME: " . DB_NAME . "<br>";
echo "DB_HOST: " . DB_HOST . "<br>";
$v = $pdo->query("SELECT valor FROM configuracion WHERE clave='ticket_correlativo'")->fetchColumn();
echo "ticket_correlativo = " . $v . "<br>";
$v2 = $pdo->query("SELECT valor FROM configuracion WHERE clave='ticket_serie'")->fetchColumn();
echo "ticket_serie = " . $v2 . "<br>";
$count = $pdo->query("SELECT COUNT(*) FROM Ventas WHERE TipoComprobante='ticket' AND Estado='Completada'")->fetchColumn();
echo "Ventas ticket completadas = " . $count . "<br>";
