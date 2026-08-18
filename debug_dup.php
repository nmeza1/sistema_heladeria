<?php
require_once __DIR__ . '/config/database.php';
global $pdo;

echo "<pre>";
echo "=== CLAVES DUPLICADAS ===\n";
$stmt = $pdo->query("SELECT clave, COUNT(*) as cnt FROM configuracion GROUP BY clave HAVING cnt > 1");
$dupes = $stmt->fetchAll();
if ($dupes) {
    foreach ($dupes as $d) {
        echo "DUPLICADO: {$d['clave']} ({$d['cnt']} veces)\n";
        $rows = $pdo->query("SELECT * FROM configuracion WHERE clave='{$d['clave']}'")->fetchAll();
        foreach ($rows as $r) {
            echo "  id={$r['id']} valor='{$r['valor']}'\n";
        }
    }
} else {
    echo "No hay claves duplicadas\n";
}

echo "\n=== ticket_correlativo ===\n";
$stmt = $pdo->query("SELECT * FROM configuracion WHERE clave = 'ticket_correlativo'");
$rows = $stmt->fetchAll();
foreach ($rows as $r) {
    echo "id={$r['id']} valor='{$r['valor']}'\n";
}

echo "\n=== Todas las claves tipo correlativo/serie ===\n";
$stmt = $pdo->query("SELECT * FROM configuracion WHERE clave LIKE '%correlativo' OR clave LIKE '%_serie' ORDER BY clave");
$rows = $stmt->fetchAll();
foreach ($rows as $r) {
    echo "id={$r['id']} clave='{$r['clave']}' valor='{$r['valor']}'\n";
}

echo "\n=== Simulando AjustesController ===\n";
$configAll = $pdo->query("SELECT * FROM configuracion ORDER BY id")->fetchAll();
$configMap = [];
foreach ($configAll as $c) $configMap[$c['clave']] = $c['valor'];
echo "configMap[ticket_correlativo] = " . var_export($configMap['ticket_correlativo'] ?? 'NO EXISTE', true) . "\n";
$corr = (int)($configMap['ticket_correlativo'] ?? 1);
$serie = $configMap['ticket_serie'] ?? '001';
$ult = $serie . '-' . str_pad(max($corr - 1, 0), 8, '0', STR_PAD_LEFT);
echo "Mostraria: Ticket $ult | Siguiente: " . $serie . '-' . str_pad($corr, 8, '0', STR_PAD_LEFT) . "\n";
echo "</pre>";
