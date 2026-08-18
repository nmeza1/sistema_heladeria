<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class RentabilidadController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';

        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();

        // KPIs globales
        $kpis = $this->getKPIs($desde, $hasta, $socio);

        // Resumen por socio
        $resumenSocios = $this->getResumenPorSocio($desde, $hasta, $socio);

        // Tabla productos
        list($page, $perPage, $offset) = Pagination::getParams(25);
        $productos = $this->getRentabilidadProductos($desde, $hasta, $socio, $perPage, $offset);
        $totalProductos = $this->countRentabilidadProductos($desde, $hasta, $socio);
        $totalPages = (int)ceil($totalProductos / $perPage);
        $baseUrl = "index.php?page=rentabilidad&desde=" . urlencode($desde) . "&hasta=" . urlencode($hasta) . "&socio=" . urlencode($socio);
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $totalProductos, $perPage);

        // Caja chica por socio
        $cajasChicas = $this->getCajasChicas($socio);
        list($mPage, $mPerPage, $mOffset) = Pagination::getParams(25, 'm');
        $movimientos = $this->getMovimientos($desde, $hasta, $socio, $mPerPage, $mOffset);
        $totalMovimientos = $this->countMovimientos($desde, $hasta, $socio);
        $mTotalPages = (int)ceil($totalMovimientos / $mPerPage);
        $mBaseUrl = "index.php?page=rentabilidad&desde=" . urlencode($desde) . "&hasta=" . urlencode($hasta) . "&socio=" . urlencode($socio);
        $mPagination = Pagination::render($mPage, $mTotalPages, $mBaseUrl, $totalMovimientos, $mPerPage, 'm');
        $resumenCategorias = $this->getResumenCategorias($desde, $hasta, $socio);

        // Caja egresos
        $egresosCaja = $this->getEgresosCaja($desde, $hasta, $socio);

        require_once __DIR__ . '/../views/rentabilidad/index.php';
    }

    public function gastos() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'crear') {
                $socioId = $_POST['socio_id'];
                $categoria = $_POST['categoria'];
                $monto = (float)$_POST['monto'];
                $concepto = $_POST['concepto'];
                $comprobante = $_POST['comprobante'] ?? null;
                $motivo = $_POST['motivo'] ?? null;
                $fecha = $_POST['fecha'];
                $notas = $_POST['notas'] ?? null;
                $userId = $_SESSION['usuario_id'] ?? 1;

                // 1. Insertar en gastos_operativos
                $this->pdo->prepare("INSERT INTO gastos_operativos (socio_id, concepto, comprobante, motivo, monto, tipo, categoria, fecha, usuario_id, notas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$socioId, $concepto, $comprobante, $motivo, $monto, $_POST['tipo'] ?? 'variable', $categoria, $fecha, $userId, $notas]);

                // 2. Insertar como egreso en caja chica
                $this->pdo->prepare("INSERT INTO caja_chica_movimientos (caja_chica_id, socio_id, tipo, categoria, concepto, comprobante, motivo, monto, fecha, usuario_id, notas)
                    SELECT id, ?, 'egreso', ?, ?, ?, ?, ?, ?, ?, ?
                    FROM caja_chica WHERE socio_id = ? AND estado = 'abierta' LIMIT 1")
                    ->execute([$socioId, $categoria, $concepto, $comprobante, $motivo, $monto, $fecha, $userId, $notas, $socioId]);

                // 3. Actualizar saldo caja chica
                $this->actualizarSaldo($socioId);

                header("Location: index.php?page=rentabilidad&msg=gasto_creado");
                exit();
            } elseif ($action === 'eliminar') {
                // Obtener datos del gasto antes de eliminar
                $gasto = $this->pdo->prepare("SELECT * FROM gastos_operativos WHERE id = ?");
                $gasto->execute([$_POST['id']]);
                $gasto = $gasto->fetch();

                if ($gasto) {
                    // Eliminar de gastos_operativos
                    $this->pdo->prepare("DELETE FROM gastos_operativos WHERE id = ?")->execute([$_POST['id']]);

                    // Eliminar de caja_chica_movimientos
                    $this->pdo->prepare("DELETE FROM caja_chica_movimientos WHERE socio_id = ? AND concepto = ? AND monto = ? AND fecha = ? AND tipo = 'egreso' LIMIT 1")
                        ->execute([$gasto['socio_id'], $gasto['concepto'], $gasto['monto'], $gasto['fecha']]);

                    $this->actualizarSaldo($gasto['socio_id']);
                }

                header("Location: index.php?page=rentabilidad&msg=gasto_eliminado");
                exit();
            }
        }
        header("Location: index.php?page=rentabilidad");
        exit();
    }

    public function cajaChica() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'abrir') {
                $this->pdo->prepare("INSERT INTO caja_chica (socio_id, monto_inicial, saldo_actual, descripcion, estado, fecha_apertura, usuario_id)
                    VALUES (?, ?, ?, ?, 'abierta', ?, ?)")
                    ->execute([$_POST['socio_id'], $_POST['monto_inicial'], $_POST['monto_inicial'], $_POST['descripcion'] ?? null, $_POST['fecha'] ?? date('Y-m-d'), $_SESSION['usuario_id'] ?? 1]);
                header("Location: index.php?page=rentabilidad&msg=caja_abierta");
                exit();
            } elseif ($action === 'cerrar') {
                $this->pdo->prepare("UPDATE caja_chica SET estado = 'cerrada', fecha_cierre = CURDATE() WHERE id = ?")->execute([$_POST['id']]);
                header("Location: index.php?page=rentabilidad&msg=caja_cerrada");
                exit();
            } elseif ($action === 'ingreso') {
                $socioId = $_POST['socio_id'];
                $this->pdo->prepare("INSERT INTO caja_chica_movimientos (caja_chica_id, socio_id, tipo, categoria, concepto, monto, fecha, usuario_id)
                    SELECT id, ?, 'ingreso', ?, ?, ?, ?, ?
                    FROM caja_chica WHERE socio_id = ? AND estado = 'abierta' LIMIT 1")
                    ->execute([$socioId, $_POST['categoria'] ?? 'Ingreso', $_POST['concepto'], $_POST['monto'], $_POST['fecha'] ?? date('Y-m-d'), $_SESSION['usuario_id'] ?? 1, $socioId]);
                $this->actualizarSaldo($socioId);
                header("Location: index.php?page=rentabilidad&msg=ingresoRegistrado");
                exit();
            }
        }
        header("Location: index.php?page=rentabilidad");
        exit();
    }

    public function exportar() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        $formato = $_GET['formato'] ?? 'excel';
        $tipo = $_GET['tipo'] ?? 'productos';

        if ($tipo === 'productos') {
            $data = $this->getRentabilidadProductos($desde, $hasta, $socio, 10000, 0);
        } else {
            $data = $this->getResumenPorSocio($desde, $hasta, $socio);
        }

        $kpis = $this->getKPIs($desde, $hasta, $socio);
        $resumenCategorias = $this->getResumenCategorias($desde, $hasta, $socio);

        if ($formato === 'excel') {
            $this->exportarExcel($data, $kpis, $resumenCategorias, $desde, $hasta, $tipo);
        } else {
            $this->exportarPdf($data, $kpis, $resumenCategorias, $desde, $hasta, $tipo);
        }
    }

    private function actualizarSaldo($socioId) {
        $caja = $this->pdo->prepare("SELECT id, monto_inicial FROM caja_chica WHERE socio_id = ? AND estado = 'abierta' LIMIT 1");
        $caja->execute([$socioId]);
        $caja = $caja->fetch();
        if (!$caja) return;

        $egresos = $this->pdo->prepare("SELECT COALESCE(SUM(monto), 0) FROM caja_chica_movimientos WHERE caja_chica_id = ? AND tipo = 'egreso'");
        $egresos->execute([$caja['id']]);
        $totalEgresos = (float)$egresos->fetchColumn();

        $ingresos = $this->pdo->prepare("SELECT COALESCE(SUM(monto), 0) FROM caja_chica_movimientos WHERE caja_chica_id = ? AND tipo = 'ingreso'");
        $ingresos->execute([$caja['id']]);
        $totalIngresos = (float)$ingresos->fetchColumn();

        $saldo = (float)$caja['monto_inicial'] - $totalEgresos + $totalIngresos;
        $this->pdo->prepare("UPDATE caja_chica SET saldo_actual = ? WHERE id = ?")->execute([$saldo, $caja['id']]);
    }

    private function getKPIs($desde, $hasta, $socio) {
        $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }

        $sql = "SELECT
            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as ingresos_brutos,
            COALESCE(SUM(p.PrecioCosto * dv.Cantidad), 0) as costo_venta,
            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad) - SUM(p.PrecioCosto * dv.Cantidad), 0) as ganancia_bruta,
            COALESCE(SUM(dv.Cantidad), 0) as unidades_vendidas,
            COUNT(DISTINCT dv.ID_Venta) as num_ventas,
            COALESCE(AVG(dv.PrecioVendido), 0) as precio_promedio
        FROM DetalleVenta dv
        JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
        JOIN Productos p ON dv.ID_Producto = p.ID_Producto
        WHERE $where";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $ventas = $stmt->fetch();

        // Gastos de caja chica
        $whereG = "cm.tipo = 'egreso' AND DATE(cm.fecha) BETWEEN ? AND ?";
        $paramsG = [$desde, $hasta];
        if ($socio !== '0') { $whereG .= " AND cm.socio_id = ?"; $paramsG[] = $socio; }
        $stmtG = $this->pdo->prepare("SELECT COALESCE(SUM(cm.monto), 0) as total FROM caja_chica_movimientos cm WHERE $whereG");
        $stmtG->execute($paramsG);
        $gastosTotal = (float)$stmtG->fetchColumn();

        // Caja egresos (ventas)
        $whereE = "DATE(ce.created_at) BETWEEN ? AND ?";
        $paramsE = [$desde, $hasta];
        if ($socio !== '0') { $whereE .= " AND c.sucursal_id = ?"; $paramsE[] = $socio; }
        $stmtE = $this->pdo->prepare("SELECT COALESCE(SUM(ce.monto), 0) as total FROM caja_egresos ce JOIN caja c ON ce.caja_id = c.id WHERE $whereE");
        $stmtE->execute($paramsE);
        $egresosTotal = (float)$stmtE->fetchColumn();

        $ingresos = (float)$ventas['ingresos_brutos'];
        $costoVenta = (float)$ventas['costo_venta'];
        $gananciaBruta = (float)$ventas['ganancia_bruta'];
        $gastoTotal = $gastosTotal + $egresosTotal;
        $gananciaNeta = $gananciaBruta - $gastoTotal;

        return [
            'ingresos_brutos'   => $ingresos,
            'costo_venta'       => $costoVenta,
            'ganancia_bruta'    => $gananciaBruta,
            'margen_bruto'      => $ingresos > 0 ? ($gananciaBruta / $ingresos * 100) : 0,
            'gastos_operativos' => $gastosTotal,
            'egresos_caja'      => $egresosTotal,
            'total_gastos'      => $gastoTotal,
            'ganancia_neta'     => $gananciaNeta,
            'margen_neto'       => $ingresos > 0 ? ($gananciaNeta / $ingresos * 100) : 0,
            'unidades_vendidas' => (int)$ventas['unidades_vendidas'],
            'num_ventas'        => (int)$ventas['num_ventas'],
            'ticket_promedio'   => (int)$ventas['num_ventas'] > 0 ? $ingresos / (int)$ventas['num_ventas'] : 0,
            'precio_promedio'   => (float)$ventas['precio_promedio'],
        ];
    }

    private function getResumenPorSocio($desde, $hasta, $socio) {
        $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }

        $sql = "SELECT
            s.ID_Socio, s.NombreSocio,
            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as ingresos_brutos,
            COALESCE(SUM(p.PrecioCosto * dv.Cantidad), 0) as costo_venta,
            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad) - SUM(p.PrecioCosto * dv.Cantidad), 0) as ganancia_bruta,
            COALESCE(SUM(dv.Cantidad), 0) as unidades,
            COUNT(DISTINCT dv.ID_Venta) as num_ventas
        FROM DetalleVenta dv
        JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
        JOIN Productos p ON dv.ID_Producto = p.ID_Producto
        JOIN Socios s ON dv.ID_Socio = s.ID_Socio
        WHERE $where
        GROUP BY s.ID_Socio, s.NombreSocio
        ORDER BY s.ID_Socio";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Gastos por socio desde caja chica
        $whereG = "cm.tipo = 'egreso' AND DATE(cm.fecha) BETWEEN ? AND ?";
        $paramsG = [$desde, $hasta];
        $stmtG = $this->pdo->prepare("SELECT cm.socio_id, SUM(cm.monto) as total FROM caja_chica_movimientos cm WHERE $whereG GROUP BY cm.socio_id");
        $stmtG->execute($paramsG);
        $gastosMap = [];
        foreach ($stmtG->fetchAll() as $g) $gastosMap[$g['socio_id']] = (float)$g['total'];

        // Categorías por socio
        $stmtCat = $this->pdo->prepare("SELECT cm.socio_id, cm.categoria, SUM(cm.monto) as total
            FROM caja_chica_movimientos cm WHERE $whereG GROUP BY cm.socio_id, cm.categoria ORDER BY cm.socio_id, total DESC");
        $stmtCat->execute($paramsG);
        $catMap = [];
        foreach ($stmtCat->fetchAll() as $c) {
            if (!isset($catMap[$c['socio_id']])) $catMap[$c['socio_id']] = [];
            $catMap[$c['socio_id']][] = ['categoria' => $c['categoria'], 'total' => (float)$c['total']];
        }

        foreach ($rows as &$r) {
            $ing = (float)$r['ingresos_brutos'];
            $gastos = $gastosMap[$r['ID_Socio']] ?? 0;
            $r['gastos_operativos'] = $gastos;
            $r['ganancia_neta'] = (float)$r['ganancia_bruta'] - $gastos;
            $r['margen_bruto'] = $ing > 0 ? ((float)$r['ganancia_bruta'] / $ing * 100) : 0;
            $r['margen_neto'] = $ing > 0 ? ($r['ganancia_neta'] / $ing * 100) : 0;
            $r['ticket_promedio'] = (int)$r['num_ventas'] > 0 ? $ing / (int)$r['num_ventas'] : 0;
            $r['categorias'] = $catMap[$r['ID_Socio']] ?? [];
        }
        return $rows;
    }

    private function getRentabilidadProductos($desde, $hasta, $socio, $limit, $offset) {
        $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }

        $sql = "SELECT
            p.Nombre as producto,
            s.NombreSocio as socio,
            SUM(dv.Cantidad) as unidades,
            ROUND(AVG(dv.PrecioVendido), 2) as precio_venta,
            ROUND(AVG(p.PrecioCosto), 2) as precio_costo,
            SUM(dv.PrecioVendido * dv.Cantidad) as ingresos,
            SUM(p.PrecioCosto * dv.Cantidad) as costos,
            SUM(dv.PrecioVendido * dv.Cantidad) - SUM(p.PrecioCosto * dv.Cantidad) as ganancia,
            ROUND(
                CASE WHEN SUM(dv.PrecioVendido * dv.Cantidad) > 0
                THEN (SUM(dv.PrecioVendido * dv.Cantidad) - SUM(p.PrecioCosto * dv.Cantidad)) / SUM(dv.PrecioVendido * dv.Cantidad) * 100
                ELSE 0 END, 1
            ) as margen
        FROM DetalleVenta dv
        JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
        JOIN Productos p ON dv.ID_Producto = p.ID_Producto
        JOIN Socios s ON dv.ID_Socio = s.ID_Socio
        WHERE $where
        GROUP BY dv.ID_Producto, p.Nombre, s.ID_Socio, s.NombreSocio
        ORDER BY ganancia DESC
        LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function countRentabilidadProductos($desde, $hasta, $socio) {
        $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }
        $sql = "SELECT COUNT(*) FROM (SELECT dv.ID_Producto FROM DetalleVenta dv
                JOIN Ventas v ON dv.ID_Venta = v.ID_Venta WHERE $where GROUP BY dv.ID_Producto) t";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function getCajasChicas($socio) {
        $where = $socio !== '0' ? "WHERE cc.socio_id = ?" : "";
        $params = $socio !== '0' ? [$socio] : [];
        $sql = "SELECT cc.*, s.NombreSocio,
            (SELECT COUNT(*) FROM caja_chica_movimientos cm WHERE cm.caja_chica_id = cc.id AND cm.tipo = 'egreso') as num_egresos,
            (SELECT COUNT(*) FROM caja_chica_movimientos cm WHERE cm.caja_chica_id = cc.id AND cm.tipo = 'ingreso') as num_ingresos
            FROM caja_chica cc JOIN Socios s ON cc.socio_id = s.ID_Socio $where
            ORDER BY cc.fecha_apertura DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function getMovimientos($desde, $hasta, $socio, $limit, $offset = 0) {
        $where = "DATE(cm.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND cm.socio_id = ?"; $params[] = $socio; }
        $sql = "SELECT cm.*, s.NombreSocio
            FROM caja_chica_movimientos cm
            JOIN Socios s ON cm.socio_id = s.ID_Socio
            WHERE $where
            ORDER BY cm.fecha DESC, cm.id DESC
            LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function countMovimientos($desde, $hasta, $socio) {
        $where = "DATE(cm.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND cm.socio_id = ?"; $params[] = $socio; }
        $sql = "SELECT COUNT(*) FROM caja_chica_movimientos cm WHERE $where";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function getResumenCategorias($desde, $hasta, $socio) {
        $where = "cm.tipo = 'egreso' AND DATE(cm.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND cm.socio_id = ?"; $params[] = $socio; }
        $sql = "SELECT cm.categoria, SUM(cm.monto) as total, COUNT(*) as items
            FROM caja_chica_movimientos cm WHERE $where
            GROUP BY cm.categoria ORDER BY total DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function getEgresosCaja($desde, $hasta, $socio) {
        $where = "DATE(ce.created_at) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND c.sucursal_id = ?"; $params[] = $socio; }
        $sql = "SELECT ce.concepto, ce.tipo, SUM(ce.monto) as total
                FROM caja_egresos ce JOIN caja c ON ce.caja_id = c.id
                WHERE $where GROUP BY ce.concepto, ce.tipo ORDER BY total DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function exportarExcel($data, $kpis, $resumenCategorias, $desde, $hasta, $tipo) {
        header('Content-Type: application/vnd.ms-excel');
        header("Content-Disposition: attachment; filename=rentabilidad_{$desde}_{$hasta}.xls");
        echo '<table border="1">';
        echo '<tr><th colspan="8" style="background:#0f1d35; color:#fff; font-size:14px;">REPORTE DE RENTABILIDAD</th></tr>';
        echo '<tr><td colspan="4"><b>Desde:</b> ' . $desde . '</td><td colspan="4"><b>Hasta:</b> ' . $hasta . '</td></tr>';

        echo '<tr style="background:#e8f5e9;"><th>Ingresos</th><th>Costo</th><th>Gan. Bruta</th><th>Margen Bruto</th><th>Gastos</th><th>Gan. Neta</th><th>Margen Neto</th><th>Ticket Prom.</th></tr>';
        echo "<tr>";
        echo "<td>S/ " . number_format($kpis['ingresos_brutos'], 2) . "</td>";
        echo "<td>S/ " . number_format($kpis['costo_venta'], 2) . "</td>";
        echo "<td>S/ " . number_format($kpis['ganancia_bruta'], 2) . "</td>";
        echo "<td>" . number_format($kpis['margen_bruto'], 1) . "%</td>";
        echo "<td>S/ " . number_format($kpis['total_gastos'], 2) . "</td>";
        echo "<td>S/ " . number_format($kpis['ganancia_neta'], 2) . "</td>";
        echo "<td>" . number_format($kpis['margen_neto'], 1) . "%</td>";
        echo "<td>S/ " . number_format($kpis['ticket_promedio'], 2) . "</td>";
        echo "</tr>";

        // Resumen categorías
        echo '<tr style="background:#fff3e0;"><th colspan="8">GASTOS POR CATEGORÍA</th></tr>';
        echo '<tr style="background:#f5f5f5;"><th>Categoría</th><th>Items</th><th>Total</th><th></th><th></th><th></th><th></th><th></th></tr>';
        foreach ($resumenCategorias as $cat) {
            echo "<tr><td>{$cat['categoria']}</td><td>{$cat['items']}</td><td>S/ " . number_format($cat['total'], 2) . "</td><td></td><td></td><td></td><td></td><td></td></tr>";
        }

        // Detalle
        if (!empty($data)) {
            echo '<tr style="background:#0f1d35; color:#fff;">';
            foreach (array_keys($data[0]) as $k) echo "<th>" . htmlspecialchars(ucwords(str_replace('_', ' ', $k))) . "</th>";
            echo '</tr>';
            foreach ($data as $row) {
                echo '<tr>';
                foreach ($row as $k => $v) {
                    if (is_numeric($v) && $v > 0 && (strpos($k, 'precio') !== false || strpos($k, 'ingreso') !== false || strpos($k, 'costo') !== false || strpos($k, 'ganancia') !== false))
                        echo "<td>S/ " . number_format((float)$v, 2) . "</td>";
                    elseif (strpos($k, 'margen') !== false)
                        echo "<td>" . number_format((float)$v, 1) . "%</td>";
                    else
                        echo "<td>" . htmlspecialchars($v) . "</td>";
                }
                echo '</tr>';
            }
        }
        echo '</table>';
        exit();
    }

    private function exportarPdf($data, $kpis, $resumenCategorias, $desde, $hasta, $tipo) {
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Disposition: attachment; filename=rentabilidad_{$desde}_{$hasta}.html");
        ?>
        <!DOCTYPE html>
        <html><head><meta charset="UTF-8"><title>Rentabilidad</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
            h1 { font-size: 16px; color: #0f1d35; }
            .info { color: #666; margin-bottom: 10px; }
            .kpi-grid { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
            .kpi-box { background: #f5f5f5; border: 1px solid #ddd; border-radius: 6px; padding: 10px 14px; text-align: center; min-width: 110px; }
            .kpi-box b { display: block; font-size: 16px; color: #0f1d35; }
            .kpi-box small { color: #666; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background: #0f1d35; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
            td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 10px; }
        </style></head><body>
        <h1>REPORTE DE RENTABILIDAD</h1>
        <div class="info">Periodo: <?= $desde ?> - <?= $hasta ?></div>
        <div class="kpi-grid">
            <div class="kpi-box"><b>S/ <?= number_format($kpis['ingresos_brutos'], 2) ?></b><small>Ingresos</small></div>
            <div class="kpi-box"><b>S/ <?= number_format($kpis['costo_venta'], 2) ?></b><small>Costo</small></div>
            <div class="kpi-box"><b>S/ <?= number_format($kpis['ganancia_bruta'], 2) ?></b><small>Gan. Bruta (<?= number_format($kpis['margen_bruto'], 1) ?>%)</small></div>
            <div class="kpi-box"><b>S/ <?= number_format($kpis['total_gastos'], 2) ?></b><small>Gastos</small></div>
            <div class="kpi-box"><b>S/ <?= number_format($kpis['ganancia_neta'], 2) ?></b><small>Gan. Neta (<?= number_format($kpis['margen_neto'], 1) ?>%)</small></div>
        </div>
        <h3>Gastos por Categoría</h3>
        <table>
            <tr><th>Categoría</th><th>Items</th><th>Total</th></tr>
            <?php foreach ($resumenCategorias as $cat): ?>
            <tr><td><?= $cat['categoria'] ?></td><td><?= $cat['items'] ?></td><td>S/ <?= number_format($cat['total'], 2) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <?php if (!empty($data)): ?>
        <h3>Detalle</h3>
        <table>
        <tr><?php foreach (array_keys($data[0]) as $k) echo "<th>" . htmlspecialchars(ucwords(str_replace('_', ' ', $k))) . "</th>"; ?></tr>
        <?php foreach ($data as $row): ?>
        <tr><?php foreach ($row as $v) echo "<td>" . htmlspecialchars($v) . "</td>"; ?></tr>
        <?php endforeach; ?>
        </table>
        <?php endif; ?>
        </body></html>
        <?php
        exit();
    }

    public function reporteGastos() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        $agrupar = $_GET['agrupar'] ?? 'diario'; // diario | mensual | categoria

        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();

        // Obtener gastos detallados (con paginacion)
        $where = "cm.tipo = 'egreso' AND DATE(cm.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND cm.socio_id = ?"; $params[] = $socio; }

        list($gPage, $gPerPage, $gOffset) = Pagination::getParams(50, 'g');
        $sql = "SELECT cm.*, s.NombreSocio
                FROM caja_chica_movimientos cm
                JOIN Socios s ON cm.socio_id = s.ID_Socio
                WHERE $where
                ORDER BY cm.fecha DESC, cm.id DESC
                LIMIT $gPerPage OFFSET $gOffset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $gastos = $stmt->fetchAll();

        $sqlCount = "SELECT COUNT(*) FROM caja_chica_movimientos cm WHERE $where";
        $stmtCount = $this->pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $gTotal = (int)$stmtCount->fetchColumn();
        $gTotalPages = (int)ceil($gTotal / $gPerPage);
        $gBaseUrl = "index.php?page=rentabilidad.reporteGastos&desde=" . urlencode($desde) . "&hasta=" . urlencode($hasta) . "&socio=" . urlencode($socio) . "&agrupar=" . urlencode($agrupar);
        $gPagination = Pagination::render($gPage, $gTotalPages, $gBaseUrl, $gTotal, $gPerPage, 'g');

        // Resumen por categoria
        $sqlCat = "SELECT cm.categoria, COUNT(*) as items, SUM(cm.monto) as total
                   FROM caja_chica_movimientos cm WHERE $where
                   GROUP BY cm.categoria ORDER BY total DESC";
        $stmtCat = $this->pdo->prepare($sqlCat);
        $stmtCat->execute($params);
        $resumenCategorias = $stmtCat->fetchAll();

        // Resumen por socio
        $sqlSocio = "SELECT s.ID_Socio, s.NombreSocio, COUNT(*) as items, SUM(cm.monto) as total
                     FROM caja_chica_movimientos cm
                     JOIN Socios s ON cm.socio_id = s.ID_Socio
                     WHERE $where
                     GROUP BY s.ID_Socio, s.NombreSocio";
        $stmtSocio = $this->pdo->prepare($sqlSocio);
        $stmtSocio->execute($params);
        $resumenSocios = $stmtSocio->fetchAll();

        // Agrupacion por fecha
        $sqlFecha = "SELECT DATE(cm.fecha) as fecha, SUM(cm.monto) as total, COUNT(*) as items
                     FROM caja_chica_movimientos cm WHERE $where
                     GROUP BY DATE(cm.fecha) ORDER BY fecha";
        $stmtFecha = $this->pdo->prepare($sqlFecha);
        $stmtFecha->execute($params);
        $porFecha = $stmtFecha->fetchAll();

        // Total general
        $totalGeneral = array_sum(array_column($gastos, 'monto'));

        require_once __DIR__ . '/../views/rentabilidad/reporte_gastos.php';
    }

    public function exportarGastos() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        $formato = $_GET['formato'] ?? 'excel';

        $where = "cm.tipo = 'egreso' AND DATE(cm.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND cm.socio_id = ?"; $params[] = $socio; }

        $sql = "SELECT cm.fecha, s.NombreSocio as socio, cm.categoria, cm.concepto,
                       cm.comprobante, cm.monto, cm.motivo, cm.notas
                FROM caja_chica_movimientos cm
                JOIN Socios s ON cm.socio_id = s.ID_Socio
                WHERE $where
                ORDER BY cm.fecha DESC, s.NombreSocio, cm.categoria";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $gastos = $stmt->fetchAll();

        // Resumen
        $sqlRes = "SELECT cm.categoria, s.NombreSocio, SUM(cm.monto) as total, COUNT(*) as items
                   FROM caja_chica_movimientos cm
                   JOIN Socios s ON cm.socio_id = s.ID_Socio
                   WHERE $where
                   GROUP BY cm.categoria, s.NombreSocio ORDER BY s.NombreSocio, total DESC";
        $stmtRes = $this->pdo->prepare($sqlRes);
        $stmtRes->execute($params);
        $resumen = $stmtRes->fetchAll();

        $totalGeneral = array_sum(array_column($gastos, 'monto'));

        if ($formato === 'excel') {
            header('Content-Type: application/vnd.ms-excel');
            header("Content-Disposition: attachment; filename=gastos_{$desde}_{$hasta}.xls");
            echo '<table border="1">';
            echo '<tr><th colspan="8" style="background:#0f1d35; color:#fff; font-size:14px;">REPORTE DE GASTOS</th></tr>';
            echo '<tr><td colspan="4"><b>Desde:</b> ' . $desde . '</td><td colspan="4"><b>Hasta:</b> ' . $hasta . '</td></tr>';

            // Resumen por categoria
            echo '<tr style="background:#e8f5e9;"><th>Categoria</th><th>Socio</th><th>Items</th><th>Total</th></tr>';
            foreach ($resumen as $r) {
                echo "<tr><td>{$r['categoria']}</td><td>{$r['NombreSocio']}</td><td>{$r['items']}</td><td>S/ " . number_format($r['total'], 2) . "</td></tr>";
            }
            echo "<tr style='background:#fff3e0; font-weight:bold;'><td colspan='3'>TOTAL</td><td>S/ " . number_format($totalGeneral, 2) . "</td></tr>";

            // Detalle
            echo '<tr style="background:#0f1d35; color:#fff;"><th>Fecha</th><th>Socio</th><th>Categoria</th><th>Concepto</th><th>Comprobante</th><th>Monto</th><th>Motivo</th><th>Notas</th></tr>';
            foreach ($gastos as $g) {
                echo "<tr>";
                echo "<td>" . date('d/m/Y', strtotime($g['fecha'])) . "</td>";
                echo "<td>{$g['socio']}</td>";
                echo "<td>{$g['categoria']}</td>";
                echo "<td>" . htmlspecialchars($g['concepto']) . "</td>";
                echo "<td>" . htmlspecialchars($g['comprobante'] ?? '-') . "</td>";
                echo "<td>S/ " . number_format((float)$g['monto'], 2) . "</td>";
                echo "<td>" . htmlspecialchars($g['motivo'] ?? '-') . "</td>";
                echo "<td>" . htmlspecialchars($g['notas'] ?? '-') . "</td>";
                echo "</tr>";
            }
            echo '</table>';
        } else {
            header('Content-Type: text/html; charset=utf-8');
            header("Content-Disposition: attachment; filename=gastos_{$desde}_{$hasta}.html");
            ?>
            <!DOCTYPE html>
            <html><head><meta charset="UTF-8"><title>Reporte de Gastos</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
                h1 { font-size: 16px; color: #0f1d35; }
                .info { color: #666; margin-bottom: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th { background: #0f1d35; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
                td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 10px; }
                tr:nth-child(even) { background: #fafafa; }
                .total-row { background: #fff3e0; font-weight: bold; }
            </style></head><body>
            <h1>REPORTE DE GASTOS</h1>
            <div class="info">Periodo: <?= $desde ?> - <?= $hasta ?> | Generado: <?= date('d/m/Y H:i') ?></div>
            <p><b>Total gastos:</b> S/ <?= number_format($totalGeneral, 2) ?></p>
            <table>
                <tr><th>Fecha</th><th>Socio</th><th>Categoria</th><th>Concepto</th><th>Comprobante</th><th>Monto</th><th>Motivo</th></tr>
                <?php foreach ($gastos as $g): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($g['fecha'])) ?></td>
                    <td><?= $g['socio'] ?></td>
                    <td><?= $g['categoria'] ?></td>
                    <td><?= htmlspecialchars($g['concepto']) ?></td>
                    <td><?= htmlspecialchars($g['comprobante'] ?? '-') ?></td>
                    <td>S/ <?= number_format((float)$g['monto'], 2) ?></td>
                    <td><?= htmlspecialchars($g['motivo'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row"><td colspan="5">TOTAL</td><td>S/ <?= number_format($totalGeneral, 2) ?></td><td></td></tr>
            </table>
            </body></html>
            <?php
        }
        exit();
    }
}
