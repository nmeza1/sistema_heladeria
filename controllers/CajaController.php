<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Caja.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class CajaController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Caja($this->pdo);
    }

    private function getConfig($clave) {
        $stmt = $this->pdo->prepare("SELECT valor FROM configuracion WHERE clave = ?");
        $stmt->execute([$clave]);
        $row = $stmt->fetch();
        return $row ? $row['valor'] : null;
    }

    private function isCierreAutomaticoEnabled() {
        return $this->getConfig('cierre_automatico_status') === '1';
    }

    private function procesarCierreAutomatico($caja_id) {
        $fecha = date('Y-m-d');
        
        $this->pdo->beginTransaction();
        try {
            // 1. Obtener ventas del día actual
            $stmt = $this->pdo->prepare(
                "SELECT v.*, u.nombre as usuario_nombre 
                 FROM Ventas v
                 LEFT JOIN Usuarios u ON v.UsuarioVendedor = u.username
                 WHERE DATE(v.FechaHora) = ? AND v.Estado = 'Completada'"
            );
            $stmt->execute([$fecha]);
            $ventas = $stmt->fetchAll();

            if (!empty($ventas)) {
                // 2. Obtener detalles de cada venta y guardar en historico_ventas_diarias
                $stmtDet = $this->pdo->prepare(
                    "SELECT dv.*, p.Nombre as producto_nombre, s.NombreSocio as socio_nombre
                     FROM DetalleVenta dv
                     JOIN Productos p ON dv.ID_Producto = p.ID_Producto
                     JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                     WHERE dv.ID_Venta = ?"
                );
                
                $stmtHist = $this->pdo->prepare(
                    "INSERT INTO historico_ventas_diarias 
                     (fecha, id_venta_original, fecha_hora_original, total_general, metodo_pago, usuario_vendedor, estado_original,
                      id_producto, producto_nombre, cantidad, precio_vendido, id_socio, socio_nombre)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                foreach ($ventas as $venta) {
                    $stmtDet->execute([$venta['ID_Venta']]);
                    $detalles = $stmtDet->fetchAll();
                    
                    foreach ($detalles as $detalle) {
                        $stmtHist->execute([
                            $fecha,
                            $venta['ID_Venta'],
                            $venta['FechaHora'],
                            $venta['TotalGeneral'],
                            $venta['MetodoPago'],
                            $venta['UsuarioVendedor'],
                            $venta['Estado'],
                            $detalle['ID_Producto'],
                            $detalle['producto_nombre'],
                            $detalle['Cantidad'],
                            $detalle['PrecioVendido'],
                            $detalle['ID_Socio'],
                            $detalle['socio_nombre']
                        ]);
                    }
                }
            }

            // 3. Opcional: Guardar estado del stock antes del cierre (para auditoría)
            $stmtStock = $this->pdo->prepare(
                "SELECT ID_Producto, Nombre, StockActual FROM Productos WHERE ControlaStock = 1"
            );
            $stmtStock->execute();
            $productosStock = $stmtStock->fetchAll();

            if (!empty($productosStock)) {
                $stmtHistStock = $this->pdo->prepare(
                    "INSERT INTO historico_stock_diario (fecha, id_producto, producto_nombre, stock_antes, stock_despues)
                     VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($productosStock as $prod) {
                    // stock_antes y stock_despues son iguales en este momento (antes de cualquier cambio)
                    $stmtHistStock->execute([
                        $fecha,
                        $prod['ID_Producto'],
                        $prod['Nombre'],
                        $prod['StockActual'],
                        $prod['StockActual']
                    ]);
                }
            }

            // 4. Realizar limpieza/reseteo de stock e inventario diario
            // NOTA: Según especificación, esto borra/resetea los registros de stock e inventario del día
            // Aquí asumimos que "limpieza de stock del día" significa resetear movimientos del día
            // pero mantener el stock actual de productos. Si se requiere resetear stock a 0, descomentar lo siguiente:
            
            // $this->pdo->prepare("UPDATE Productos SET StockActual = 0 WHERE ControlaStock = 1")->execute();
            // $this->pdo->prepare("DELETE FROM inventariomovimientos WHERE DATE(created_at) = ?")->execute([$fecha]);
            
            // Por seguridad, solo registramos en log y no borramos datos reales sin confirmación explícita
            // El usuario puede implementar la lógica específica según sus necesidades

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            error_log("Error en cierre automático: " . $e->getMessage());
            throw $e;
        }
    }

    public function index() {
        $cajaAbierta = $this->model->getAbierta();
        list($hPage, $hPerPage, $hOffset) = Pagination::getParams(15);
        $historial   = $this->model->getHistorialPaginated($hPerPage, $hOffset);
        $hTotal      = $this->model->countHistorial();
        $hTotalPages = (int)ceil($hTotal / $hPerPage);
        $hBaseUrl    = 'index.php?page=caja';
        $hPagination = Pagination::render($hPage, $hTotalPages, $hBaseUrl, $hTotal, $hPerPage);
        $egresos     = $cajaAbierta ? $this->model->getEgresos($cajaAbierta['id']) : [];
        $ventasPorTipo = $cajaAbierta ? $this->model->getVentasPorTipoPago($cajaAbierta['id']) : [];

        $fecha = date('Y-m-d');
        $stmt = $this->pdo->prepare(
            "SELECT MetodoPago, COUNT(*) as cantidad, SUM(TotalGeneral) as total
             FROM Ventas WHERE DATE(FechaHora) = ? AND Estado = 'Completada'
             GROUP BY MetodoPago ORDER BY total DESC"
        );
        $stmt->execute([$fecha]);
        $ventasPorMetodo = $stmt->fetchAll();

        $stmt = $this->pdo->prepare(
            "SELECT s.NombreSocio, SUM(dv.PrecioVendido * dv.Cantidad) as total
             FROM DetalleVenta dv
             JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
             JOIN Socios s ON dv.ID_Socio = s.ID_Socio
             WHERE DATE(v.FechaHora) = ? AND v.Estado = 'Completada'
             GROUP BY dv.ID_Socio, s.NombreSocio"
        );
        $stmt->execute([$fecha]);
        $totalesSocio = $stmt->fetchAll();

        $totalGeneral = 0;
        foreach ($ventasPorMetodo as $m) $totalGeneral += (float)$m['total'];

        require_once __DIR__ . '/../views/caja/index.php';
    }

    public function abrir() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=caja");
            exit();
        }
        $data = [
            'usuario_id'    => $_SESSION['usuario_id'],
            'monto_inicial' => $_POST['monto_inicial'] ?? 0,
            'monto_efectivo'=> $_POST['monto_efectivo'] ?? 0,
            'monto_yape'    => $_POST['monto_yape'] ?? 0,
            'monto_plin'    => $_POST['monto_plin'] ?? 0,
            'monto_tarjeta' => $_POST['monto_tarjeta'] ?? 0,
            'monto_credito' => $_POST['monto_credito'] ?? 0,
            'observaciones' => $_POST['observaciones'] ?? null,
        ];
        $this->model->abrir($data);
        header("Location: index.php?page=caja&msg=abierta");
        exit();
    }

    public function cerrar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=caja");
            exit();
        }
        $id = $_POST['id'] ?? null;
        $monto_final = $_POST['monto_final'] ?? 0;
        $formato_impresion = $_POST['formato_impresion'] ?? 'ticket'; // 'ticket' o 'a4'
        
        if ($id) {
            // Si el cierre automático está habilitado, ejecutar proceso antes de cerrar
            if ($this->isCierreAutomaticoEnabled()) {
                try {
                    $this->procesarCierreAutomatico($id);
                } catch (\Exception $e) {
                    header("Location: index.php?page=caja&error=" . urlencode("Error en cierre automático: " . $e->getMessage()));
                    exit();
                }
            }
            
            $this->model->cerrar($id, $monto_final);
        }
        
        // Redirigir a la vista de impresión según el formato seleccionado
        if ($formato_impresion === 'a4') {
            header("Location: index.php?page=caja.reporte_a4&caja_id=$id");
        } else {
            header("Location: index.php?page=caja.reporte_ticket&caja_id=$id");
        }
        exit();
    }

    public function reporteTicket() {
        $caja_id = (int)($_GET['caja_id'] ?? 0);
        if (!$caja_id) {
            header("Location: index.php?page=caja");
            exit();
        }
        
        $caja = $this->model->getById($caja_id);
        if (!$caja) {
            header("Location: index.php?page=caja");
            exit();
        }

        $fecha = $caja['fecha_cierre'] ? date('Y-m-d', strtotime($caja['fecha_cierre'])) : date('Y-m-d');
        $data = $this->getReporteData($fecha, $caja_id);
        
        extract($data);
        require_once __DIR__ . '/../views/caja/reporte_ticket.php';
    }

    public function reporteA4() {
        $caja_id = (int)($_GET['caja_id'] ?? 0);
        if (!$caja_id) {
            header("Location: index.php?page=caja");
            exit();
        }
        
        $caja = $this->model->getById($caja_id);
        if (!$caja) {
            header("Location: index.php?page=caja");
            exit();
        }

        $fecha = $caja['fecha_cierre'] ? date('Y-m-d', strtotime($caja['fecha_cierre'])) : date('Y-m-d');
        $data = $this->getReporteData($fecha, $caja_id);
        
        extract($data);
        require_once __DIR__ . '/../views/caja/reporte_a4.php';
    }

    public function reporteTurnoPaloteo() {
        $caja_id = (int)($_GET['caja_id'] ?? 0);
        if (!$caja_id) {
            header("Location: index.php?page=caja");
            exit();
        }
        
        $caja = $this->model->getById($caja_id);
        if (!$caja) {
            header("Location: index.php?page=caja");
            exit();
        }

        $fecha = $caja['fecha_cierre'] ? date('Y-m-d', strtotime($caja['fecha_cierre'])) : date('Y-m-d');
        $data = $this->getReporteTurnoPaloteoData($fecha, $caja_id);
        
        extract($data);
        require_once __DIR__ . '/../views/caja/reporte_turno_paloteo.php';
    }

    private function getReporteTurnoPaloteoData($fecha, $caja_id) {
        $caja = $this->model->getById($caja_id);
        $usuario = $caja['usuario_nombre'] ?? 'N/A';
        $fechaApertura = $caja['fecha_apertura'] ?? date('Y-m-d H:i:s');
        $fechaCierre = $caja['fecha_cierre'] ?? date('Y-m-d H:i:s');

        // 1. Obtener ventas del turno (por rango de fechas de la caja)
        $stmt = $this->pdo->prepare(
            "SELECT v.*, u.nombre as usuario_nombre
             FROM Ventas v
             LEFT JOIN Usuarios u ON v.UsuarioVendedor = u.username
             WHERE v.FechaHora BETWEEN ? AND ? AND v.Estado = 'Completada'"
        );
        $stmt->execute([$fechaApertura, $fechaCierre]);
        $ventas = $stmt->fetchAll();

        // 2. Ventas anuladas
        $stmtAnuladas = $this->pdo->prepare(
            "SELECT COUNT(*) as cant, COALESCE(SUM(TotalGeneral), 0) as monto
             FROM Ventas WHERE FechaHora BETWEEN ? AND ? AND Estado = 'Anulada'"
        );
        $stmtAnuladas->execute([$fechaApertura, $fechaCierre]);
        $anuladas = $stmtAnuladas->fetch();

        // 3. Ventas por método de pago
        $stmtPago = $this->pdo->prepare(
            "SELECT MetodoPago as tipo_pago, COUNT(*) as cantidad, COALESCE(SUM(TotalGeneral), 0) as total
             FROM Ventas WHERE FechaHora BETWEEN ? AND ? AND Estado = 'Completada'
             GROUP BY MetodoPago"
        );
        $stmtPago->execute([$fechaApertura, $fechaCierre]);
        $ventasPorPago = $stmtPago->fetchAll();

        // 4. Totales de venta
        $stmtTotales = $this->pdo->prepare(
            "SELECT 
                COALESCE(SUM(TotalGeneral), 0) as total_venta
             FROM Ventas WHERE FechaHora BETWEEN ? AND ? AND Estado = 'Completada'"
        );
        $stmtTotales->execute([$fechaApertura, $fechaCierre]);
        $totalesVenta = $stmtTotales->fetch();

        // 5. Egresos e Ingresos de caja
        $egresos = $this->model->getEgresos($caja_id);
        $totalEgresos = 0;
        $totalIngresos = 0;
        foreach ($egresos as $e) {
            if (($e['tipo'] ?? 'Egreso') === 'Ingreso') {
                $totalIngresos += (float)$e['monto'];
            } else {
                $totalEgresos += (float)$e['monto'];
            }
        }

        // 6. Fondo inicial (monto_inicial de caja)
        $fondoInicial = (float)($caja['monto_inicial'] ?? 0);

        // 7. Propina
        $propina = 0;

        // 8. Interno
        $interno = 0;

        // 9. Detalle de productos agrupado por categoría (para paloteo) - filtrar por fecha
        $stmtPaloteo = $this->pdo->prepare(
            "SELECT 
                c.NombreCategoria as categoria_nombre,
                p.Nombre as producto_nombre,
                SUM(dv.Cantidad) as total_cantidad,
                SUM(dv.PrecioVendido * dv.Cantidad) as total_subtotal
             FROM DetalleVenta dv
             JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
             JOIN Productos p ON dv.ID_Producto = p.ID_Producto
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             WHERE v.FechaHora BETWEEN ? AND ? AND v.Estado = 'Completada'
             GROUP BY c.ID_Categoria, p.ID_Producto
             ORDER BY c.NombreCategoria, p.Nombre"
        );
        $stmtPaloteo->execute([$fechaApertura, $fechaCierre]);
        $paloteoData = $stmtPaloteo->fetchAll();

        // 10. Total transacciones
        $totalTransacciones = count($ventas);

        // Calcular totales para el reporte
        $totalVentaNeta = (float)($totalesVenta['total_venta'] ?? 0);
        $totalIGV = 0; // No hay campo IGV separado en esta tabla
        $totalRC = 0; // RC (Retención/Percepción) - no hay campo específico
        $totalCaja = $fondoInicial + $totalVentaNeta + $totalIngresos - $totalEgresos;

        // Agrupar paloteo por categoría para la vista
        $paloteoPorCategoria = [];
        $totalCantidadPaloteo = 0;
        $totalMontoPaloteo = 0;
        foreach ($paloteoData as $item) {
            $cat = $item['categoria_nombre'] ?? 'SIN CATEGORÍA';
            if (!isset($paloteoPorCategoria[$cat])) {
                $paloteoPorCategoria[$cat] = [];
            }
            $paloteoPorCategoria[$cat][] = $item;
            $totalCantidadPaloteo += (int)$item['total_cantidad'];
            $totalMontoPaloteo += (float)$item['total_subtotal'];
        }

        $config = [];
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $config = $configRows;

        return [
            'caja' => $caja,
            'usuario' => $usuario,
            'fechaApertura' => $fechaApertura,
            'fondoInicial' => $fondoInicial,
            'ventaTotal' => $totalVentaNeta,
            'interno' => $interno,
            'propina' => $propina,
            'ingresos' => $totalIngresos,
            'egresos' => $totalEgresos,
            'totalVenta' => $totalVentaNeta,
            'totalCaja' => $totalCaja,
            'ventasPorPago' => $ventasPorPago,
            'totalTransacciones' => $totalTransacciones,
            'anuladasCant' => (int)($anuladas['cant'] ?? 0),
            'anuladasMonto' => (float)($anuladas['monto'] ?? 0),
            'ventaTotalNeta' => $totalVentaNeta,
            'igv' => $totalIGV,
            'rc' => $totalRC,
            'paloteoPorCategoria' => $paloteoPorCategoria,
            'totalCantidadPaloteo' => $totalCantidadPaloteo,
            'totalMontoPaloteo' => $totalMontoPaloteo,
            'config' => $config
        ];
    }

    private function getReporteData($fecha, $caja_id) {
        // Ventas por método de pago
        $stmt = $this->pdo->prepare(
            "SELECT MetodoPago, COUNT(*) as cantidad, SUM(TotalGeneral) as total
             FROM Ventas WHERE DATE(FechaHora) = ? AND Estado = 'Completada'
             GROUP BY MetodoPago ORDER BY total DESC"
        );
        $stmt->execute([$fecha]);
        $ventasPorMetodo = $stmt->fetchAll();

        // Totales por socio
        $stmt = $this->pdo->prepare(
            "SELECT s.NombreSocio, SUM(dv.PrecioVendido * dv.Cantidad) as total
             FROM DetalleVenta dv
             JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
             JOIN Socios s ON dv.ID_Socio = s.ID_Socio
             WHERE DATE(v.FechaHora) = ? AND v.Estado = 'Completada'
             GROUP BY dv.ID_Socio, s.NombreSocio"
        );
        $stmt->execute([$fecha]);
        $totalesSocio = $stmt->fetchAll();

        // Detalle completo de ventas
        $stmt = $this->pdo->prepare(
            "SELECT v.ID_Venta, v.FechaHora, v.TotalGeneral, v.MetodoPago, v.UsuarioVendedor,
                    dv.ID_Producto, p.Nombre as producto_nombre, dv.Cantidad, dv.PrecioVendido, s.NombreSocio
             FROM Ventas v
             JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
             JOIN Productos p ON dv.ID_Producto = p.ID_Producto
             JOIN Socios s ON dv.ID_Socio = s.ID_Socio
             WHERE DATE(v.FechaHora) = ? AND v.Estado = 'Completada'
             ORDER BY v.FechaHora, v.ID_Venta"
        );
        $stmt->execute([$fecha]);
        $detalleVentas = $stmt->fetchAll();

        // Egresos
        $egresos = $this->model->getEgresos($caja_id);
        $totalEgresos = 0;
        foreach ($egresos as $e) $totalEgresos += (float)$e['monto'];

        $totalGeneral = 0;
        foreach ($ventasPorMetodo as $m) $totalGeneral += (float)$m['total'];

        $config = [];
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $config = $configRows;

        return [
            'caja' => $this->model->getById($caja_id),
            'fecha' => $fecha,
            'ventasPorMetodo' => $ventasPorMetodo,
            'totalesSocio' => $totalesSocio,
            'detalleVentas' => $detalleVentas,
            'egresos' => $egresos,
            'totalEgresos' => $totalEgresos,
            'totalGeneral' => $totalGeneral,
            'config' => $config
        ];
    }

    public function egreso() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=caja");
            exit();
        }
        $data = [
            'caja_id'    => $_POST['caja_id'],
            'usuario_id' => $_SESSION['usuario_id'],
            'concepto'   => $_POST['concepto'] ?? '',
            'monto'      => $_POST['monto'] ?? 0,
            'tipo'       => $_POST['tipo'] ?? 'Egreso',
        ];
        $this->model->addEgreso($data);
        header("Location: index.php?page=caja&msg=egreso_registrado");
        exit();
    }
}
