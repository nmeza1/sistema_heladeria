<?php
/**
 * Migracion: Agregar facturacion electronica al sistema heladeria
 * Ejecutar desde navegador: http://localhost/sistema-heladeria/migrar_facturacion.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h2>Migracion: Facturacion Electronica</h2>";

// 1. Crear tablas SUNAT
echo "<p><b>1. Creando tablas SUNAT...</b></p>";
$sqlFile = __DIR__ . '/database/facturacion_sunat.sql';
if (file_exists($sqlFile)) {
    $sql = file_get_contents($sqlFile);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $created = 0;
    foreach ($statements as $stmt) {
        if (empty($stmt) || str_starts_with($stmt, '--')) continue;
        try {
            $pdo->exec($stmt);
            $created++;
        } catch (\PDOException $e) {
            echo "<small style='color:orange;'>Aviso: " . $e->getMessage() . "</small><br>";
        }
    }
    echo "<span style='color:green;'>OK</span> - $created sentencias ejecutadas<br>";
} else {
    echo "<span style='color:red;'>ERROR</span> - No se encontro $sqlFile<br>";
}

// 2. Actualizar menu_items para heladeria
echo "<p><b>2. Actualizando menu_items...</b></p>";
$menuFile = __DIR__ . '/database/menu_items.sql';
if (file_exists($menuFile)) {
    $sql = file_get_contents($menuFile);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $executed = 0;
    foreach ($statements as $stmt) {
        if (empty($stmt) || str_starts_with($stmt, '--')) continue;
        try {
            $pdo->exec($stmt);
            $executed++;
        } catch (\PDOException $e) {
            echo "<small style='color:orange;'>Aviso: " . $e->getMessage() . "</small><br>";
        }
    }
    echo "<span style='color:green;'>OK</span> - $executed sentencias ejecutadas<br>";
}

// 3. Verificar tablas creadas
echo "<p><b>3. Verificando tablas...</b></p>";
$tablas = ['comprobantes_electronicos', 'series_documentos', 'resumenes_diarios', 'comunicaciones_baja'];
foreach ($tablas as $t) {
    $existe = $pdo->query("SHOW TABLES LIKE '$t'")->fetch();
    echo "&nbsp;&nbsp;" . ($existe ? "<span style='color:green;'>OK</span>" : "<span style='color:red;'>FALTA</span>") . " $t<br>";
}

// 4. Verificar series
echo "<p><b>4. Verificando series...</b></p>";
$series = $pdo->query("SELECT COUNT(*) FROM series_documentos")->fetchColumn();
echo "&nbsp;&nbsp;$series series documentales configuradas<br>";

// 5. Verificar configuracion SUNAT
echo "<p><b>5. Verificando configuracion SUNAT...</b></p>";
$configSunat = $pdo->query("SELECT COUNT(*) FROM configuracion WHERE clave LIKE 'sunat_%'")->fetchColumn();
echo "&nbsp;&nbsp;$configSunat configuraciones SUNAT<br>";

echo "<hr>";
echo "<p><b>Migracion completada!</b></p>";
echo "<p><a href='index.php?page=facturacion.configuracion'>Ir a Configuracion SUNAT</a> | <a href='index.php?page=dashboard'>Dashboard</a></p>";
