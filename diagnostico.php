<?php
/**
 * SCRIPT DE DIAGNOSTICO - Heladeria & Crackies
 * 
 * Sube este archivo al servidor del cliente como "diagnostico.php?token=diag2024"
 * y accede a el via navegador para identificar problemas de rendimiento.
 * 
 * ⚠️ BORRALO del servidor despues de usarlo.
 */

// Proteccion basica por token
if (!isset($_GET['token']) || $_GET['token'] !== 'diag2024') {
    die('Acceso denegado. Usa: ?token=diag2024');
}

// =============================================
// 1. INFORMACION DEL SERVIDOR
// =============================================
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Diagnostico</title>";
echo "<style>
body{font-family:Arial,sans-serif;margin:20px;background:#f5f5f5;}
h1{color:#0f1d35;}
.card{background:#fff;border-radius:8px;padding:16px;margin-bottom:12px;border:1px solid #ddd;}
.ok{color:#10b981;font-weight:bold;}
.warn{color:#f59e0b;font-weight:bold;}
.err{color:#ef4444;font-weight:bold;}
table{width:100%;border-collapse:collapse;font-size:13px;}
td,th{padding:6px 10px;border-bottom:1px solid #eee;text-align:left;}
th{background:#f8fafc;}
</style></head><body>";
echo "<h1>🔍 Diagnostico del Servidor</h1>";

// =============================================
// 2. CONFIGURACION PHP
// =============================================
echo "<div class='card'>";
echo "<h2>⚙️ Configuracion PHP</h2>";
echo "<table>";
$checks = [
    'PHP Version' => [PHP_VERSION, 'required' => '7.4+', 'ok' => PHP_VERSION_ID >= 70400],
    'display_errors' => [ini_get('display_errors'), 'recomendado' => 'Off', 'ok' => ini_get('display_errors') == '0'],
    'upload_max_filesize' => [ini_get('upload_max_filesize'), 'recomendado' => '10M+'],
    'post_max_size' => [ini_get('post_max_size'), 'recomendado' => '10M+'],
    'memory_limit' => [ini_get('memory_limit'), 'recomendado' => '128M+'],
    'max_execution_time' => [ini_get('max_execution_time') . 's', 'recomendado' => '60s+'],
    'output_buffering' => [ini_get('output_buffering') ?: 'Off', 'recomendado' => 'On (4096+)'],
];

foreach ($checks as $name => $info) {
    $status = isset($info['ok']) ? ($info['ok'] ? '✅' : '⚠️') : 'ℹ️';
    echo "<tr><td>{$name}</td><td>{$info[0]}</td><td>{$info['recomendado']}</td><td>{$status}</td></tr>";
}
echo "</table>";
echo "</div>";

// =============================================
// 3. PRUEBA DE CONEXION A MYSQL
// =============================================
echo "<div class='card'>";
echo "<h2>🗄️ Prueba de Base de Datos</h2>";
$start = microtime(true);
try {
    require_once __DIR__ . '/config/database.php';
    $dbTime = (microtime(true) - $start) * 1000;
    
    // Probar conexion
    echo "<p class='ok'>✅ Conexion a MySQL: " . round($dbTime, 2) . " ms</p>";
    
    // Prueba de consulta simple
    $start = microtime(true);
    $pdo->query("SELECT 1")->fetch();
    $queryTime = (microtime(true) - $start) * 1000;
    $queryOk = $queryTime < 100;
    echo "<p class='" . ($queryOk ? 'ok' : 'warn') . "'>" . ($queryOk ? '✅' : '⚠️') . " Consulta simple: " . round($queryTime, 2) . " ms " . ($queryTime > 100 ? ' (LENTA!)' : '') . "</p>";
    
    // Prueba de consulta productos
    $start = microtime(true);
    $count = $pdo->query("SELECT COUNT(*) FROM Productos WHERE Activo = 1")->fetchColumn();
    $prodTime = (microtime(true) - $start) * 1000;
    echo "<p>📦 Productos activos: {$count}</p>";
    echo "<p class='" . ($prodTime < 200 ? 'ok' : 'warn') . "'>Consulta productos: " . round($prodTime, 2) . " ms</p>";
    
    // Prueba de JOIN completo (como usa la pagina)
    $start = microtime(true);
    $join = $pdo->query("SELECT p.*, c.NombreCategoria, s.NombreSocio 
        FROM Productos p 
        LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria 
        LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio 
        WHERE p.Activo = 1 
        ORDER BY p.Nombre ASC 
        LIMIT 25")->fetchAll();
    $joinTime = (microtime(true) - $start) * 1000;
    echo "<p class='" . ($joinTime < 500 ? 'ok' : 'warn') . "'>Consulta JOIN productos: " . round($joinTime, 2) . " ms " . ($joinTime > 500 ? ' (LENTA!)' : '') . "</p>";
    
    // Verificar tablas
    $tables = $pdo->query("SHOW TABLE STATUS")->fetchAll(PDO::FETCH_ASSOC);
    $totalSize = 0;
    foreach ($tables as $t) {
        $totalSize += $t['Data_length'] + $t['Index_length'];
    }
    echo "<p>💾 Total BD: " . round($totalSize / 1024 / 1024, 2) . " MB (" . count($tables) . " tablas)</p>";
    
} catch (Exception $e) {
    echo "<p class='err'>❌ ERROR BD: " . htmlspecialchars($e->getMessage()) . "</p>";
}
echo "</div>";

// =============================================
// 4. PRUEBA DE CARGA DE PAGINA
// =============================================
echo "<div class='card'>";
echo "<h2>📤 Prueba de carga de pagina productos</h2>";

if (function_exists('curl_init')) {
    $protocol = ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://';
    $basePath = dirname($_SERVER['SCRIPT_NAME']);
    $url = $protocol . $_SERVER['HTTP_HOST'] . $basePath . '/index.php?page=productos';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
    $error = curl_error($ch);
    curl_close($ch);
    
    $pageOk = $httpCode && $httpCode < 400;
    echo "<p class='" . ($pageOk ? 'ok' : 'err') . "'>" . ($pageOk ? '✅' : '❌') . " Pagina carga en: " . round($totalTime, 0) . " ms " . ($totalTime > 3000 ? ' (MUY LENTA!)' : '') . "</p>";
    if ($error) echo "<p class='err'>Error: " . htmlspecialchars($error) . "</p>";
    if (!$pageOk) echo "<p class='err'>HTTP Code: " . $httpCode . " (redirigio al login, normal si no hay sesion)</p>";
} else {
    echo "<p class='warn'>⚠️ curl no disponible. No se puede probar la carga de pagina.</p>";
}

echo "</div>";

// =============================================
// 5. RESUMEN
// =============================================
echo "<div class='card'>";
echo "<h2>📋 Resumen</h2>";
echo "<p><b>⚠️ En rojo = problemas que causan el lag</b></p>";
echo "<ul>";
echo "<li><b>display_errors = On</b> → Cualquier aviso PHP rompe los redirects. El sistema se queda en blanco.</li>";
echo "<li><b>Consultas lentas (>500ms)</b> → El servidor MySQL es lento. Cambiar de hosting.</li>";
echo "<li><b>max_execution_time bajo</b> → PHP se mata antes de terminar.</li>";
echo "<li><b>output_buffering Off</b> → Los errores se envian antes que los headers, rompiendo redirects.</li>";
echo "</ul>";
echo "</div>";

echo "<p style='color:#999;font-size:11px;'>🔒 BORRA este archivo del servidor despues de usarlo.</p>";
echo "</body></html>";
