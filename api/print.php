<?php
/**
 * Endpoint de Impresion Termica
 * Uso: POST index.php?page=print
 * Body JSON: { venta_id, metodo, tipo }
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/services/PrintService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo no permitido']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['venta_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'venta_id requerido']);
    exit();
}

$ventaId = (int)$input['venta_id'];
$metodo = $input['metodo'] ?? 'preview'; // ip | bluetooth | preview
$tipo = $input['tipo'] ?? 'ticket'; // ticket | 80mm

// Obtener configuracion
$configRows = $pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(PDO::FETCH_KEY_PAIR);

// Obtener venta
$venta = $pdo->prepare("SELECT v.*, GROUP_CONCAT(DISTINCT s.NombreSocio) as socios
    FROM Ventas v
    LEFT JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
    LEFT JOIN Socios s ON dv.ID_Socio = s.ID_Socio
    WHERE v.ID_Venta = ?
    GROUP BY v.ID_Venta");
$venta->execute([$ventaId]);
$venta = $venta->fetch();

if (!$venta) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Venta no encontrada']);
    exit();
}

// Obtener detalles
$detalles = $pdo->prepare("SELECT dv.*, p.Nombre as producto_nombre
    FROM DetalleVenta dv
    JOIN Productos p ON dv.ID_Producto = p.ID_Producto
    WHERE dv.ID_Venta = ?");
$detalles->execute([$ventaId]);
$detalles = $detalles->fetchAll();

// Configurar impresora
$config = [
    'impresora_ip'      => $configRows['impresora_ip'] ?? '192.168.1.100',
    'impresora_puerto'   => $configRows['impresora_puerto'] ?? '9100',
    'impresora_metodo'   => $metodo,
    'empresa_nombre'     => $configRows['empresa_nombre'] ?? 'Heladeria & Crackies',
    'empresa_ruc'        => $configRows['empresa_ruc'] ?? '',
    'empresa_direccion'  => $configRows['empresa_direccion'] ?? '',
    'empresa_telefono'   => $configRows['empresa_telefono'] ?? '',
    'moneda_simbolo'     => $configRows['moneda_simbolo'] ?? 'S/',
];

$printer = new PrintService($config);

// Imprimir
$options = [
    'numero' => str_pad($ventaId, 8, '0', STR_PAD_LEFT),
    'socios' => $venta['socios'] ?? '',
    'tipo_comprobante' => strtoupper($tipo),
];

if ($metodo === 'bluetooth') {
    // Retornar datos para app Bluetooth
    $btData = $printer->getBluetoothData($venta, $detalles, $options);
    echo json_encode([
        'success' => true,
        'method' => 'bluetooth',
        'data' => $btData,
    ]);
} else {
    // Imprimir directo por IP o preview
    $result = $printer->imprimirVenta($venta, $detalles, $options);
    echo json_encode($result);
}
