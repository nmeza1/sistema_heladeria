<?php
// Output buffering para evitar errores de 'headers already sent'
ob_start();

// En maquina local mostrar errores, en produccion solo registrar
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1']);
if ($isLocal) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

session_start();

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/config/database.php';

$page = $_GET['page'] ?? 'dashboard';

if ($page !== 'login' && !isset($_SESSION['usuario_id'])) {
    header("Location: index.php?page=login");
    exit();
}

if ($page === 'login' && isset($_SESSION['usuario_id'])) {
    header("Location: index.php?page=dashboard");
    exit();
}

$rutas = [
    'login'                => ['AuthController',        'login'],
    'logout'               => ['AuthController',        'logout'],
    'dashboard'            => ['DashboardController',   'index'],
    'productos'            => ['ProductosController',   'index'],
    'productos.crear'      => ['ProductosController',   'crear'],
    'productos.editar'     => ['ProductosController',   'editar'],
    'productos.eliminar'   => ['ProductosController',   'eliminar'],
    'categorias'           => ['CategoriasController',  'index'],
    'categorias.crear'     => ['CategoriasController',  'crear'],
    'categorias.editar'    => ['CategoriasController',  'editar'],
    'categorias.eliminar'  => ['CategoriasController',  'eliminar'],
    'ventas'               => ['VentasController',      'index'],
    'ventas.pos'           => ['VentasController',      'pos'],
    'ventas.crear'         => ['VentasController',      'crear'],
    'ventas.anular'        => ['VentasController',      'anular'],
    'ventas.detalle'       => ['VentasController',      'detalle'],
    'ventas.imprimir'      => ['VentasController',      'imprimir'],
    'ventas.exportar'      => ['VentasController',      'exportar'],
    'caja'                 => ['CajaController',        'index'],
    'caja.abrir'           => ['CajaController',        'abrir'],
    'caja.cerrar'          => ['CajaController',        'cerrar'],
    'caja.egreso'          => ['CajaController',        'egreso'],
    'caja.reporte_ticket'  => ['CajaController',        'reporteTicket'],
    'caja.reporte_a4'      => ['CajaController',        'reporteA4'],
    'caja.reporte_turno'   => ['CajaController',        'reporteTurnoPaloteo'],
    'reportes'             => ['ReportesController',    'index'],
    'reportes.exportar'    => ['ReportesController',    'exportar'],
    'usuarios'             => ['UsuariosController',    'index'],
    'usuarios.crear'       => ['UsuariosController',    'crear'],
    'usuarios.editar'      => ['UsuariosController',    'editar'],
    'usuarios.eliminar'    => ['UsuariosController',    'eliminar'],
    'proveedores'          => ['ProveedoresController', 'index'],
    'proveedores.crear'    => ['ProveedoresController', 'crear'],
    'proveedores.editar'   => ['ProveedoresController', 'editar'],
    'proveedores.eliminar' => ['ProveedoresController', 'eliminar'],
    'clientes'             => ['ClientesController',    'index'],
    'clientes.crear'       => ['ClientesController',    'crear'],
    'clientes.eliminar'    => ['ClientesController',    'eliminar'],
    'roles'                => ['RolesController',       'index'],
    'roles.crear'          => ['RolesController',       'crear'],
    'roles.editar'         => ['RolesController',       'editar'],
    'roles.eliminar'       => ['RolesController',       'eliminar'],
    'roles.menu'           => ['RolesController',       'menu'],
    'roles.guardar_menu'   => ['RolesController',       'guardar_menu'],
    'facturacion'                => ['FacturacionController', 'index'],
    'facturacion.show'           => ['FacturacionController', 'show'],
    'facturacion.emitir'         => ['FacturacionController', 'emitir'],
    'facturacion.enviar'         => ['FacturacionController', 'enviar'],
    'facturacion.anular'         => ['FacturacionController', 'anular'],
    'facturacion.nota_debito'    => ['FacturacionController', 'notaDebito'],
    'facturacion.xml'            => ['FacturacionController', 'descargarXml'],
    'facturacion.cdr'            => ['FacturacionController', 'descargarCdr'],
    'facturacion.pdf'            => ['FacturacionController', 'pdf'],
    'facturacion.ticket'         => ['FacturacionController', 'ticket'],
    'facturacion.configuracion'  => ['FacturacionController', 'configuracion'],
    'facturacion.guardar_config' => ['FacturacionController', 'guardarConfiguracion'],
    'facturacion.crear_serie'    => ['FacturacionController', 'crearSerie'],
    'facturacion.resumenes'      => ['FacturacionController', 'resumenes'],
    'facturacion.generar_resumen'=> ['FacturacionController', 'generarResumen'],
    'stock'                => ['StockController',         'index'],
    'stock.agregar'        => ['StockController',         'agregar'],
    'stock.quitar'         => ['StockController',         'quitar'],
    'stock.exportar'       => ['StockController',         'exportar'],
    'rentabilidad'         => ['RentabilidadController',  'index'],
    'rentabilidad.gastos'  => ['RentabilidadController',  'gastos'],
    'rentabilidad.cajaChica'=> ['RentabilidadController',  'cajaChica'],
    'rentabilidad.exportar'=> ['RentabilidadController',  'exportar'],
    'rentabilidad.reporteGastos' => ['RentabilidadController', 'reporteGastos'],
    'rentabilidad.exportarGastos' => ['RentabilidadController', 'exportarGastos'],
    'ajustes'              => ['AjustesController',       'index'],
    'ajustes.correlativos' => ['AjustesController',       'correlativosAjax'],
    'gastos'               => ['GastosController',        'index'],
    'gastos.crear'         => ['GastosController',        'crear'],
    'gastos.editar'        => ['GastosController',        'editar'],
    'gastos.eliminar'      => ['GastosController',        'eliminar'],
    'gastos.obtener'       => ['GastosController',        'obtener'],
    'gastos.reporte'       => ['GastosController',        'reporte'],
    'gastos.exportar'      => ['GastosController',        'exportar'],
    'inventario_fisico'                => ['InventarioFisicoController', 'index'],
    'inventario_fisico.crear'          => ['InventarioFisicoController', 'crear'],
    'inventario_fisico.cargar'         => ['InventarioFisicoController', 'cargar'],
    'inventario_fisico.guardar'        => ['InventarioFisicoController', 'guardar'],
    'inventario_fisico.cerrar'         => ['InventarioFisicoController', 'cerrar'],
    'inventario_fisico.detalle'        => ['InventarioFisicoController', 'detalle'],
    'inventario_fisico.eliminar'       => ['InventarioFisicoController', 'eliminar'],
    'inventario_fisico.exportar'       => ['InventarioFisicoController', 'exportar'],
];

if (isset($rutas[$page])) {
    [$controllerName, $method] = $rutas[$page];
    require_once BASE_PATH . "/controllers/{$controllerName}.php";
    $controller = new $controllerName($pdo ?? null);
    $controller->$method();
} else {
    http_response_code(404);
    echo "<h1>Pagina no encontrada</h1><a href='index.php'>Volver al inicio</a>";
}
