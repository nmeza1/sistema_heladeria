<?php
require_once __DIR__ . '/config/database.php';

$claves = [
    ['impresora_ip', '192.168.1.100', 'IP de la impresora termica'],
    ['impresora_puerto', '9100', 'Puerto TCP de la impresora'],
    ['impresora_metodo', 'ip', 'Metodo de impresion: ip, bluetooth, preview'],
    ['impresora_paper_width', '80', 'Ancho del papel en mm (58 o 80)'],
];

$stmt = $pdo->prepare("INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?)");
foreach ($claves as $c) {
    $stmt->execute($c);
    echo "Config: {$c[0]} = {$c[1]}\n";
}

// Agregar ruta de API
echo "\nOK - Configuraciones de impresora agregadas\n";
